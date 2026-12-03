document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('registerForm');
    if (!form) return;

    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var phoneRegex = /^[0-9+\-\s]{7,15}$/;
    var passRegex  = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/;

    function setError(field, message) {
        document.getElementById(field + '-error').textContent = message;
    }

    form.addEventListener('submit', function (e) {
        var valid = true;
        var v = function (id) { return document.getElementById(id).value; };

        ['full_name', 'email', 'phone', 'address_line',
 'password', 'confirm_password'].forEach(function (f) { setError(f, ''); });

        if (v('full_name').trim().length < 2) { setError('full_name', 'Enter your full name.'); valid = false; }
        if (!emailRegex.test(v('email').trim())) { setError('email', 'Enter a valid email address.'); valid = false; }
        if (!phoneRegex.test(v('phone').trim())) { setError('phone', 'Enter a valid phone number (7-15 digits).'); valid = false; }
        
        if (v('address_line').trim() === '') { setError('address_line', 'Delivery address is required.'); valid = false; }
        if (!passRegex.test(v('password'))) {
            setError('password', 'Password does not meet the requirements.'); valid = false;
        }
        if (v('confirm_password') !== v('password')) {
            setError('confirm_password', 'Passwords do not match.'); valid = false;
        }

        if (!valid) {
            e.preventDefault();
        } else {
            var btn = document.getElementById('registerBtn');
            btn.disabled = true;
            btn.textContent = 'Creating account...';
        }
    });
});