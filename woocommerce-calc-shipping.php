<?php
/*
 * Plugin Name: Плагин рассчета стоимости доставки
 * Plugin URI: https://vk.com/ungten
 * Description: Ваш супер-плагин доставки для интернет-магазина WooCommerce
 * Version: 1.0.0
 * Author: Бойко Роман
 * Author URI: https://vk.com/ungten
 */



add_action('woocommerce_shipping_init', 'truemisha_add_shipping_method');

function truemisha_add_shipping_method()
{

    if (!class_exists('WC_Truemisha_Shipping_Method')) {

        class WC_Truemisha_Shipping_Method extends WC_Shipping_Method
        {
            /**
             * Конструктор класса
             */
            public function __construct()
            {
                $this->id = 'truemisha_shipping_method';
                $this->title = 'Мишин способ доставки';
                $this->method_description = 'Какое-то описание способа доставки';
                $this->enabled = $this->get_option('enabled');
                $this->init();
            }

            /**
             * Инициализируем настройки
             */
            function init()
            {
                // API настроек
                $this->init_form_fields();
                $this->add_yandex_map_api();
                $this->add_checkout_blocks();



                add_action('woocommerce_update_options_shipping_' . $this->id, array($this, 'process_admin_options'));
                wp_enqueue_script('custom-delivery-js', plugin_dir_url(__FILE__) . 'delivery.js', array('jquery'), null, true);

            }




            public function init_form_fields()
            {
                $this->form_fields = array(

                    'enabled' => array(
                        'title' => 'Включить метод',
                        'type' => 'checkbox',
                        'label' => 'Включить способ доставки',
                        'default' => 'yes'
                    ),

                    'title' => array(
                        'title' => 'Название',
                        'type' => 'text',
                        'default' => 'Доставка по карте',
                    ),

                    'api_key' => array(
                        'title' => 'API Ключ Яндекс карт',
                        'type' => 'text',
                        'description' => 'Ключ можно взять с сайта https://developer.tech.yandex.ru/',
                    ),

                    'warehouse_descr' => array(
                        'title' => 'Описание склада',
                        'type' => 'text',
                    ),

                    'warehouse_lat' => array(
                        'title' => 'Широта склада',
                        'type' => 'text',
                    ),

                    'warehouse_lon' => array(
                        'title' => 'Долгота склада',
                        'type' => 'text',
                    ),


                    'price_per_km' => array(
                        'title' => 'Цена за 1 км',
                        'type' => 'number',
                        'default' => '30',
                    ),

                    'min_cost' => array(
                        'title' => 'Минимальная стоимость доставки',
                        'type' => 'number',
                        'default' => '300',
                    ),
                );
            }

            public function add_yandex_map_api()
            {
                $api_key = $this->get_option('api_key');
                if ($api_key) {
                    wp_enqueue_script('yandex-maps-api', 'https://api-maps.yandex.ru/2.1/?apikey=' . esc_attr($api_key) . '&lang=ru_RU', array(), null, true);
                }
            }

            public function add_checkout_blocks()
            {

                add_action('woocommerce_after_checkout_billing_form', function () {
                    ?>
                    <div class="shipping_calculate_map" style="display:none;">
                        <h2 class="checkout__title">
                            Карта для рассчёта доставки
                        </h2>
                        <h3 class="checkout__descr">
                            Выберите кликом точку для доставки
                        </h3>
                        <div id="map" style="width:100%; height:300px"></div>
                        <div id="delivery-distance"></div>
                        <div id="delivery-cost"></div>
                        <input id="warehouse_lat" type="hidden" value="<?= $this->get_option('warehouse_lat') ?>">
                        <input id="warehouse_lon" type="hidden" value="<?= $this->get_option('warehouse_lon') ?>">
                        <input id="warehouse_descr" type="hidden" value="<?= $this->get_option('warehouse_descr') ?>">
                        <input id="price_per_km" type="hidden" value="<?= $this->get_option('price_per_km') ?>">
                        <input id="min_cost" type="hidden" value="<?= $this->get_option('min_cost') ?>">

                    </div>
                    <?php
                });
            }


            /**
             * Расчёт стоимости доставки
             */
            public function calculate_shipping($package = array())
            {
                $delivery_cost = WC()->session->get('truemisha_cost');

                if (!$delivery_cost) {
                    $delivery_cost = $this->get_option('min_cost');
                }

                $this->add_rate(array(
                    'id' => $this->id,
                    'label' => $this->get_option('title'),
                    'cost' => $delivery_cost,
                    'calc_tax' => 'per_order',
                ));
            }

        }
    }
}
;


add_filter('woocommerce_shipping_methods', 'truemisha_add_shipping_class');

function truemisha_add_shipping_class($methods)
{
    $methods['truemisha_shipping_method'] = 'WC_Truemisha_Shipping_Method';
    return $methods;
}



add_action('wp_ajax_truemisha_calculate_delivery', 'truemisha_calculate_delivery');
add_action('wp_ajax_nopriv_truemisha_calculate_delivery', 'truemisha_calculate_delivery');

function truemisha_calculate_delivery()
{

    if (!isset($_POST['distance'])) {
        wp_send_json_error();
    }

    $distance = floatval($_POST['distance']);

    // Получаем настройки
    $price_per_km = get_option('woocommerce_truemisha_shipping_method_settings')['price_per_km'];
    $min_cost = get_option('woocommerce_truemisha_shipping_method_settings')['min_cost'];

    $delivery_cost = $distance * floatval($price_per_km);

    if ($delivery_cost < floatval($min_cost)) {
        $delivery_cost = floatval($min_cost);
    }

    // Сохраняем в сессию WooCommerce
    WC()->session->set('truemisha_cost', $delivery_cost);

    wp_send_json_success([
        'cost' => $delivery_cost
    ]);
}


