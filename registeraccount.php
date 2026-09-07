<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Wildlife Sentinel - Create your account">
    <title>Wildlife Sentinel | Register</title>

    <!-- Shared stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>


    <!-- =========================================================
         REGISTRATION PAGE – TWO‑COLUMN LAYOUT
         ========================================================= -->

    <div class="login-page">
	
	

        <div class="login-container">

            <!-- =====================================================
                 LEFT VISUAL SIDE
                 ===================================================== -->

            <div class="login-visual">

                <!-- Slideshow background -->
                <div class="login-image">
                    <div class="slideshow">
                        <img id="registerSlideshowImage"
                             src="images/image1.jpg"
                             alt="Wildlife in a conservation area">
                    </div>
                </div>

                <!-- Overlay content -->
                <div class="login-visual-overlay">

                    <!-- Brand -->
                    <div class="login-brand">
                        <span class="brand-icon">🛡️</span>
                        Wildlife Sentinel
                    </div>

                    <!-- Text content -->
                    <div class="login-visual-content">
                        <span class="badge badge-success">● Join the mission</span>
                        <h1>Protect wildlife together.</h1>
                        <p>
                            Create your account and become part of a connected conservation
                            network that detects threats, coordinates responses, and saves lives.
                        </p>
                    </div>

                </div>

            </div>

            <!-- =====================================================
                 RIGHT FORM SIDE
                 ===================================================== -->

            <div class="login-form-section">

                <div class="login-form-wrapper">

                    <!-- Heading -->
                    <div class="login-heading">
                        <span class="badge badge-info">Get started</span>
                        <h2>Create an account</h2>
                        <p class="text-muted">Join Wildlife Sentinel and help protect our natural heritage.</p>
                    </div>

                    <!-- Registration Form -->
                    <form id="registerForm" action="backend/registeraccount.php" method="POST" novalidate>

                        <!-- Full Name -->
                        <div class="form-group">
                            <label for="fullName" class="form-label">
                                Full name <span class="required">*</span>
                            </label>
                            <input name="fullname"
                                   type="text" id="fullName"
                                   class="form-control"
                                   placeholder="e.g., Jane Ranger"
                                   required
                                   autocomplete="name">
                        </div>

                        <!-- Email -->
                        <div class="form-group">
                            <label for="email" class="form-label">
                                Email address <span class="required">*</span>
                            </label>
                            <input name="email"
                                   type="email" id="email"
                                   class="form-control"
                                   placeholder="you@example.com"
                                   required
                                   autocomplete="email">
                            <div class="form-help">We'll never share your email.</div>
                        </div>

                        <!-- Password -->
                        <div class="form-group">
                            <label for="password" class="form-label">
                                Password <span class="required">*</span>
                            </label>
                            <div class="register-password-field">
                                <input name="password"
                                       type="password" id="password"
                                       class="form-control"
                                       placeholder="Create a strong password"
                                       required
                                       autocomplete="new-password"
                                       minlength="8">
                                <button type="button"
                                        class="register-password-toggle"
                                        aria-label="Toggle password visibility"
                                        id="togglePassword">
                                    👁️
                                </button>
                            </div>
                            <div class="form-help">Minimum 8 characters.</div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="form-group">
                            <label for="confirmPassword" class="form-label">
                                Confirm password <span class="required">*</span>
                            </label>
                            <div class="register-password-field">
                                <input name="confirmPassword"
                                       type="password" id="confirmPassword"
                                       class="form-control"
                                       placeholder="Re-enter your password"
                                       required
                                       autocomplete="new-password">
                                <button type="button"
                                        class="register-password-toggle"
                                        aria-label="Toggle confirm password visibility"
                                        id="toggleConfirmPassword">
                                    👁️
                                </button>
                            </div>
                            <div id="passwordMatchError" class="form-error" style="display:none;">
                                Passwords do not match.
                            </div>
                        </div>

                        <!-- Role -->
                        <div class="form-group">
                            <label for="role" class="form-label">
                                Role <span class="required">*</span>
                            </label>
                            <select name="role" id="role" class="form-control" required>
                                <option value="">Select your role …</option>
                                <option value="RANGER">Ranger</option>
                                <option value="SCOUT">Community Scout</option>
                                <option value="OPERATOR">Lodge Operator</option>
                                <option value="SUPERVISOR">Conservation Supervisor</option>
                                <option value="ADMIN">System Administrator</option>
                            </select>
                        </div>

                        <!-- Zone (optional) -->
                        <div class="form-group">
                            <label for="zone" class="form-label">
                                Primary zone (optional)
                            </label>
                            <select name="zone" id="zone" class="form-control">
                                <option value="">None specified</option>
                                <option value="1">North Sector</option>
                                <option value="2">East Corridor</option>
                                <option value="3">West Reserve</option>
                                <option value="4">Central Valley</option>
                                <option value="5">Coastal Wetlands</option>
                            </select>
                            <div class="form-help">If you are assigned to a specific area, select it here.</div>
                        </div>

                        <!-- Terms & Conditions -->
                        <div class="form-group" style="margin-top:10px;">
                            <label class="login-remember" style="margin:0;">
                                <input name="terms" type="checkbox" id="terms" required>
                                I agree to the
                                <a href="#" style="color:var(--primary); text-decoration:underline;">Terms of Service</a>
                                and
                                <a href="#" style="color:var(--primary); text-decoration:underline;">Privacy Policy</a>.
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            Create Account
                        </button>

                        <!-- Link to Login -->
                        <p style="margin-top:20px; text-align:center; font-size:0.9rem; color:var(--muted);">
                            Already have an account?
                            <a href="login.html" style="color:var(--primary); font-weight:600;">
                                Sign in
                            </a>
                        </p>

                    </form>

                    <div class="login-security" style="margin-top:30px;">
                        <div class="login-security-icon">🔒</div>
                        <div>
                            <strong>Your data is secure</strong>
                            <p class="text-small">All information is encrypted and access is controlled by role‑based permissions.</p>
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- =========================================================
         JAVASCRIPT (only necessary)
         ========================================================= -->

    <script>
        // ----- Slideshow (same as landing page) -----
        const slideshowImages = [
            "images/image1.jpg",
            "images/image2.jpg",
            "images/image3.jpg",
            "images/image4.jpg",
            "images/image5.jpg",
            "images/image6.jpg"
        ];

        let currentImage = 0;
        const slideshowImage = document.getElementById("registerSlideshowImage");

        setInterval(() => {
            slideshowImage.style.opacity = "0";
            setTimeout(() => {
                currentImage = (currentImage + 1) % slideshowImages.length;
                slideshowImage.src = slideshowImages[currentImage];
                slideshowImage.style.opacity = "1";
            }, 600);
        }, 4000);

        // ----- Password visibility toggles -----
        function setupToggle(buttonId, inputId) {
            const button = document.getElementById(buttonId);
            const input = document.getElementById(inputId);
            if (!button || !input) return;

            button.addEventListener("click", () => {
                const type = input.getAttribute("type") === "password" ? "text" : "password";
                input.setAttribute("type", type);
                button.textContent = type === "password" ? "👁️" : "👁️‍🗨️";
                button.setAttribute("aria-label",
                    type === "password" ? "Show password" : "Hide password");
            });
        }

        setupToggle("togglePassword", "password");
        setupToggle("toggleConfirmPassword", "confirmPassword");

        // ----- Simple password match check (client-side only) -----
        const form = document.getElementById("registerForm");
        const password = document.getElementById("password");
        const confirmPassword = document.getElementById("confirmPassword");
        const matchError = document.getElementById("passwordMatchError");

        // Optional live hint
        confirmPassword.addEventListener("input", () => {
            if (confirmPassword.value.length > 0 && password.value !== confirmPassword.value) {
                matchError.style.display = "block";
            } else {
                matchError.style.display = "none";
            }
        });

        // Only block submit if passwords don't match; otherwise let form go through.
        form.addEventListener("submit", (e) => {
            matchError.style.display = "none";
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                matchError.style.display = "block";
                confirmPassword.focus();
            }
            // No preventDefault() here if passwords match – form will submit normally.
        });
    </script>

</body>

   <!-- =====================================================
         FOOTER
         ===================================================== -->

    <footer class="dashboard-footer">

        <div class="container">

            <div class="flex justify-between flex-wrap gap-md">

                <div>

                    <div class="brand"
                         style="color:white;">

                        <span class="brand-icon">
                            🛡️
                        </span>

                        Wildlife Sentinel

                    </div>

                    <p class="footer-text">
                        Intelligent wildlife protection.
                    </p>

                </div>

              

            </div>

        </div>

    </footer>


</html>