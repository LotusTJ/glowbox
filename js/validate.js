document.addEventListener('DOMContentLoaded', function () {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var phoneRegex = /^[0-9+\-\s()]{7,20}$/;
    var passRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/;

    function setFieldError(fieldId, message) {
        var errEl = document.getElementById(fieldId + '-error');
        if (errEl) {
            errEl.textContent = message;
            return true;
        }
        return false;
    }

    function clearErrors(fieldIds) {
        fieldIds.forEach(function (id) {
            setFieldError(id, '');
        });
    }

    function reportInvalid(fieldId, message, fallbackAlerts) {
        if (!setFieldError(fieldId, message)) {
            fallbackAlerts.push(message);
        }
    }

    // 1. Registration Form Validation
    var registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            var valid = true;
            var fallbackAlerts = [];
            var v = function (id) {
                var el = document.getElementById(id);
                return el ? el.value : '';
            };

            clearErrors(['full_name', 'email', 'phone', 'address_line', 'password', 'confirm_password']);

            if (v('full_name').trim().length < 2) {
                reportInvalid('full_name', 'Enter your full name.', fallbackAlerts);
                valid = false;
            }
            if (!emailRegex.test(v('email').trim())) {
                reportInvalid('email', 'Enter a valid email address.', fallbackAlerts);
                valid = false;
            }
            if (!phoneRegex.test(v('phone').trim())) {
                reportInvalid('phone', 'Enter a valid phone number (7-20 digits).', fallbackAlerts);
                valid = false;
            }
            if (v('address_line').trim() === '') {
                reportInvalid('address_line', 'Delivery address is required.', fallbackAlerts);
                valid = false;
            }
            if (!passRegex.test(v('password'))) {
                reportInvalid('password', 'Password does not meet the requirements.', fallbackAlerts);
                valid = false;
            }
            if (v('confirm_password') !== v('password')) {
                reportInvalid('confirm_password', 'Passwords do not match.', fallbackAlerts);
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
                if (fallbackAlerts.length > 0) {
                    alert(fallbackAlerts[0]);
                }
            } else {
                var btn = document.getElementById('registerBtn');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Creating account...';
                }
            }
        });
    }

    // 2. Checkout Form Validation
    var checkoutForm = document.querySelector('form[action*="checkout_action.php"]');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function (e) {
            var valid = true;
            var fallbackAlerts = [];

            var fullName = (checkoutForm.querySelector('[name="full_name"]')?.value || '').trim();
            var phone = (checkoutForm.querySelector('[name="phone"]')?.value || '').trim();
            var email = (checkoutForm.querySelector('[name="email"]')?.value || '').trim();
            var city = (checkoutForm.querySelector('[name="city"]')?.value || '').trim();
            var address = (checkoutForm.querySelector('[name="delivery_address"]')?.value || '').trim();

            clearErrors(['full_name', 'phone', 'email', 'city', 'delivery_address']);

            if (fullName.length < 2) {
                reportInvalid('full_name', 'Please enter your full name (at least 2 characters).', fallbackAlerts);
                valid = false;
            }
            if (!phoneRegex.test(phone)) {
                reportInvalid('phone', 'Please enter a valid phone number (7-20 digits).', fallbackAlerts);
                valid = false;
            }
            if (!emailRegex.test(email)) {
                reportInvalid('email', 'Please enter a valid email address.', fallbackAlerts);
                valid = false;
            }
            if (city.length < 2) {
                reportInvalid('city', 'Please enter your city or region.', fallbackAlerts);
                valid = false;
            }
            if (address.length < 5) {
                reportInvalid('delivery_address', 'Please enter a complete delivery address (at least 5 characters).', fallbackAlerts);
                valid = false;
            }

            if (!valid) {
                e.preventDefault();
                if (fallbackAlerts.length > 0) {
                    alert(fallbackAlerts[0]);
                }
            }
        });
    }

    // 3. Admin Create GlowBox Form Validation
    var glowboxForm = document.querySelector('form[action*="create_glowbox_action.php"]');
    if (glowboxForm) {
        glowboxForm.addEventListener('submit', function (e) {
            var pkgName = (glowboxForm.querySelector('[name="package_name"]')?.value || '').trim();
            var basePrice = parseFloat(glowboxForm.querySelector('[name="base_price"]')?.value || '');
            var checkedProducts = glowboxForm.querySelectorAll('input[name="include_product[]"]:checked');

            var err = '';
            if (pkgName.length < 2) {
                err = 'GlowBox name must be at least 2 non-space characters.';
            } else if (isNaN(basePrice) || basePrice <= 0) {
                err = 'Monthly price must be greater than GHS 0.00.';
            } else if (checkedProducts.length === 0) {
                err = 'Select at least one product to include inside this GlowBox.';
            }

            if (err !== '') {
                e.preventDefault();
                alert(err);
            }
        });
    }

    // 4. Admin Create Product Form Validation
    var productForm = document.querySelector('form[action*="create_product_action.php"]');
    if (productForm) {
        productForm.addEventListener('submit', function (e) {
            var prodName = (productForm.querySelector('[name="product_name"]')?.value || '').trim();
            var price = parseFloat(productForm.querySelector('[name="product_price"]')?.value || '');
            var stock = parseInt(productForm.querySelector('[name="stock_qty"]')?.value || '', 10);

            var err = '';
            if (prodName.length < 2) {
                err = 'Product name must be at least 2 non-space characters.';
            } else if (isNaN(price) || price <= 0) {
                err = 'Product price must be greater than GHS 0.00.';
            } else if (isNaN(stock) || stock < 0) {
                err = 'Stock quantity cannot be negative.';
            }

            if (err !== '') {
                e.preventDefault();
                alert(err);
            }
        });
    }
});