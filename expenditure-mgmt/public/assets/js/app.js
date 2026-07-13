// Minimal app-level JS
document.addEventListener('DOMContentLoaded', function () {
    // Auto-dismiss flash alerts after 5s
    document.querySelectorAll('.alert.alert-dismissible').forEach(function (el) {
        setTimeout(function () {
            if (window.bootstrap && bootstrap.Alert) {
                var inst = bootstrap.Alert.getOrCreateInstance(el);
                if (inst) inst.close();
            }
        }, 5000);
    });

    // Confirm destructive forms
    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault();
        });
    });
});
