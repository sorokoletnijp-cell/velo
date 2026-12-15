// ВелоПрокат: небольшие улучшения интерфейса без сборщика.
// 1) Показ полей, зависящих от типа велосипеда.
// 2) Предварительный расчёт стоимости аренды.
// 3) Подтверждение опасных действий.

document.addEventListener("DOMContentLoaded", function () {
    initBikeTypeFields();
    initRentalPreview();
    initConfirmations();
    autoHideAlerts();
});

function initBikeTypeFields() {
    var typeSelect = document.getElementById("bike-type");
    if (!typeSelect) {
        return;
    }

    var groups = document.querySelectorAll("[data-type-fields]");

    function showGroup() {
        groups.forEach(function (group) {
            group.classList.toggle("is-hidden", group.getAttribute("data-type-fields") !== typeSelect.value);
        });
    }

    typeSelect.addEventListener("change", showGroup);
    showGroup();
}

function initRentalPreview() {
    var form = document.getElementById("rental-form");
    if (!form) {
        return;
    }

    var clientSelect = document.getElementById("rental-client");
    var bikeSelect = document.getElementById("rental-bike");
    var hoursInput = document.getElementById("rental-hours");
    var preview = document.getElementById("rental-preview");

    function money(value) {
        return new Intl.NumberFormat("ru-RU", { maximumFractionDigits: 2 }).format(value) + " ₽";
    }

    function update() {
        var clientOption = clientSelect.options[clientSelect.selectedIndex];
        var bikeOption = bikeSelect.options[bikeSelect.selectedIndex];
        var hours = Number(hoursInput.value || 0);

        if (!clientSelect.value || !bikeSelect.value || hours < 1) {
            preview.textContent = "Выберите клиента и велосипед";
            return;
        }

        var discount = Number(clientOption.getAttribute("data-discount") || 0);
        var rate = Number(bikeOption.getAttribute("data-rate") || 0);
        var base = rate * hours;
        var total = base * (1 - discount);

        preview.innerHTML =
            "<div>" + money(rate) + "/час × " + hours + " ч = <strong>" + money(total) + "</strong></div>" +
            (discount > 0 ? "<div class='hint'>Скидка " + Math.round(discount * 100) + "%: −" + money(base * discount) + "</div>" : "");
    }

    clientSelect.addEventListener("change", update);
    bikeSelect.addEventListener("change", update);
    hoursInput.addEventListener("input", update);
    update();
}

function initConfirmations() {
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.getAttribute("data-confirm") || "Вы уверены?")) {
                event.preventDefault();
            }
        });
    });
}

function autoHideAlerts() {
    document.querySelectorAll(".alert--success").forEach(function (alert) {
        setTimeout(function () {
            alert.classList.add("alert--hide");
            setTimeout(function () {
                alert.remove();
            }, 400);
        }, 5000);
    });
}
