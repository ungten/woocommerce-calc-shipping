(function ($) {
  let warehouse_lat = $("#warehouse_lat").val();
  let warehouse_lon = $("#warehouse_lon").val();
  let warehouse_descr = $("#warehouse_descr").val();

  if (typeof ymaps === "undefined") {
    console.log("Yandex API not loaded");
    return;
  }

  ymaps.ready(init);

  function init() {
    var warehouseCoords = [warehouse_lat, warehouse_lon];
    var userPlacemark = null;
    var selectedCoords = null;
    var currentRoute = null;

    var myMap = new ymaps.Map("map", {
      center: warehouseCoords,
      zoom: 11,
    });

    var warehousePlacemark = new ymaps.Placemark(
      warehouseCoords,
      { balloonContent: warehouse_descr },
      { preset: "islands#blueIcon" }
    );

    myMap.geoObjects.add(warehousePlacemark);

    var calcButton = new ymaps.control.Button({
      data: {
        content: "Рассчитать стоимость",
      },
    });

    myMap.controls.add(calcButton);

    myMap.events.add("click", function (e) {
      selectedCoords = e.get("coords");

      if (userPlacemark) {
        userPlacemark.geometry.setCoordinates(selectedCoords);
      } else {
        userPlacemark = new ymaps.Placemark(
          selectedCoords,
          { balloonContent: "Адрес доставки" },
          { preset: "islands#redIcon" }
        );
        myMap.geoObjects.add(userPlacemark);
      }
    });

    calcButton.events.add("click", function () {
      if (!selectedCoords) {
        alert("Выберите адрес на карте");
        return;
      }

      if (currentRoute) {
        myMap.geoObjects.remove(currentRoute);
        currentRoute = null;
      }

      ymaps.route([warehouseCoords, selectedCoords]).then(
        function (route) {
          currentRoute = route; // сохраняем новый маршрут
          myMap.geoObjects.add(route);

          var distanceMeters = route.getLength();
          var distanceKm = (distanceMeters / 1000).toFixed(2);

          if (distanceKm > 100) {
            alert("Слишком далеко от склада :(");
            myMap.geoObjects.remove(currentRoute);
            currentRoute = null;
            return;
          }

          $("#delivery-distance").html("Расстояние: " + distanceKm + " км");

          // после того как получили distanceKm

          $.ajax({
            url: wc_checkout_params.ajax_url,
            type: "POST",
            data: {
              action: "truemisha_calculate_delivery",
              distance: distanceKm,
            },
            success: function (response) {
              if (response.success) {
                $("body").trigger("update_checkout");
              }
            },
          });

          // Геокодирование координат
          ymaps.geocode(selectedCoords).then(function (res) {
            var firstGeoObject = res.geoObjects.get(0);

            // Полный адрес
            var fullAddress = firstGeoObject.getAddressLine();

            // Получаем регион и город
            var region = firstGeoObject.getAdministrativeAreas()[0] || "";
            var city = firstGeoObject.getLocalities()[0] || "";

            // Подставляем в input-поля
            document.getElementById("billing_state").value = region;
            document.getElementById("billing_city").value = city;
            document.getElementById("billing_address_1").value = fullAddress;

            // Обновляем балун маркера
            userPlacemark.properties.set("balloonContent", fullAddress);
          });
        },
        function (error) {
          console.log("Ошибка маршрута:", error);
        }
      );
    });
  }

  function changeShippingMethod() {
    let activeMethod = $("#shipping_method input:checked").val();

    if (activeMethod === "truemisha_shipping_method") {
      $(".shipping_calculate_map").css("display", "block");
    } else {
      $(".shipping_calculate_map").css("display", "none");
    }
  }

  changeShippingMethod();

  $(document).on("change", 'input[name^="shipping_method"]', function () {
    changeShippingMethod();
  });

 


})(jQuery);
