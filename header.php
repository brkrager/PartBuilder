<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
    require_once $_SERVER['DOCUMENT_ROOT'].'/auth/login_view.php';
?>

<!-- Header -->
<header class="header-main" id="header-main">
    <a href="/index.php" class="corner-logo">
        <img src="/resources/logos/CogChampLogoWhite.png" alt="logo">
    </a>
    <nav class="topnav" id = "topnav">
        <ul class = "sidebar">
            <li onclick=hideSidebar() class="closeSidebar" id="closeSidebar"><a>&#10005;</a></li>
            <li><a href="/index.php">HOME</a></li>
            <li><a href="/part_builder.php">GET STARTED</a></li>
            <li><a href="/mech_calcs.php">MECHANICAL CALCULATORS</a></li>
            <li><a href="/materials.php">MATERIALS</a></li>
            <li><a href="/learn_more.php">LEARN MORE</a></li>
            <?php loginCorner(); ?>
        </ul>
        <ul class="nav-list">
            <li><a href="/part_builder.php">GET STARTED</a></li>
            <li><a href="/mech_calcs.php">MECHANICAL CALCULATORS</a></li>
            <li><a href="/materials.php">MATERIALS</a></li>
            <li><a href="/learn_more.php">LEARN MORE</a></li>
            
            <?php loginCorner(); ?>
        </ul>
        <?php shoppingCart(); ?>
        <a class="hamburger" id="hamburger" onclick=showSidebar()>&#9776;</a>
    </nav>

</header>

<div class = "header-block"></div>

<!-- LoginModal (hidden until "login" is clicked) -->
 <div id="loginModal" class="modal">
  <div class="modalContent">
    <button id="closeLogin" onclick=hideLogin()>&times;</button>
    

    <!-- normal login -->
    <div id="loginForm" class="centeredDiv">
      <form method="POST" action="/auth/login.php">
        <h2>Login</h2>
        <input type="hidden" name="redirect_login" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
        <input type="email" name="email" placeholder="Email" autocomplete="email" required>
        <div id="passwordField">
          <input type="password" name="password" id="password_login" placeholder="Password" autocomplete="current-password" required>
          <button type="button" onclick="showHidePassword('password_login');"><img src="/resources/symbols/eye-low-vision-solid-full.svg" alt="show"></button>
        </div> 
        <button type="submit">Login</button>
        <button type="button" onclick=showForgotPassword() class="blueLinkButton">Forgot Password?</button>
        <button type="button" onclick=showSignup() class="blueLinkButton">New Here? Sign Up</button>
        <?php display_login_errors() ?>
      </form>
    </div>

    <!-- Forgot Password -->
    <div id="forgotPasswordForm" class="centeredDiv">
      <form method="POST" action="/auth/forgot-password.php">
        <h2>Reset Password</h2>
        <input type="hidden" name="redirect_forgot" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
        <input type="email" name="email" placeholder="Enter email to reset" autocomplete="email" required>
        <button type="submit">Submit</button>
        <?php display_forgot_password_response(); ?>
      </form>
    </div>

    <!-- signup -->
    <div id="signupForm" class="centeredDiv">
      <form method="POST" action="/auth/signup.php">
        <h2>Sign Up</h2>
        <input type="hidden" name="redirect_signup" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
        <input type="email" name="email" placeholder="Email" autocomplete="email" required>
        <div id="passwordField">
          <input type="password" name="password" id="password_signup" placeholder="Password" autocomplete="new-password" required>
          <button type="button" onclick="showHidePassword('password_signup');"><img src="/resources/symbols/eye-low-vision-solid-full.svg" alt="show"></button>
        </div> 
        <label> <input type="checkbox" name="termsCheckbox" class="classicCheckbox"> I agree with the <a href="/learn_more/termsAndConditions.php" target="_blank" class="blueLink">Terms</a> and <a href="/learn_more/privacyPolicy.php" target="_blank" class="blueLink">Privacy Policy</a></label>
        <button type="submit">Sign Up</button>
        <button type="button" onclick=showLogin() class="blueLinkButton">Already Registered? Log In</button>
        <?php display_signup_errors() ?>
      </form>
    </div>

    
  </div>
</div>









<script>

  function showForgotPassword() {
    document.getElementById("loginModal").style.display = "flex";
    document.getElementById("loginForm").style.display = "none";
    document.getElementById("signupForm").style.display = "none";
    document.getElementById("forgotPasswordForm").style.display = "flex";
  }
  
  function showLogin() {
    document.getElementById("loginModal").style.display = "flex";
    document.getElementById("loginForm").style.display = "flex";
    document.getElementById("forgotPasswordForm").style.display = "none";
    document.getElementById("signupForm").style.display = "none";
  }

  function showSignup() {
    document.getElementById("loginModal").style.display = "flex";
    document.getElementById("loginForm").style.display = "none";
    document.getElementById("signupForm").style.display = "flex";
    document.getElementById("forgotPasswordForm").style.display = "none";
  }

  function hideLogin() {
    document.getElementById("loginModal").style.display = "none";
  }

  function showSidebar() {
    const sidebar = document.querySelector(".sidebar");
    sidebar.style.display = 'flex';
  }
  function hideSidebar() {
    const sidebar = document.querySelector(".sidebar");
    sidebar.style.display = 'none';
  }

  const header = document.querySelector('.header-main');
  const logo = document.querySelector('.corner-logo');
  const navList = document.querySelector('.nav-list');
  const hamburger = document.getElementById('hamburger');

  function updateHeaderLayout() {
    hideSidebar();
    header.classList.remove('collapsed'); // Reset

    // If nav overflows header, collapse it
    const isOverflowing = navList.children[0].getBoundingClientRect().left < logo.getBoundingClientRect().right;

    if (isOverflowing) {
      header.classList.add('collapsed');
    }
  }

  // Recheck layout on load and resize
  window.addEventListener('load', updateHeaderLayout);
  window.addEventListener('resize', updateHeaderLayout);

function showHidePassword(password_id) {
  const passwordField = document.getElementById(password_id);
  const type = passwordField.getAttribute("type") === "password" ? "text" : "password";
  passwordField.setAttribute("type", type);
}


</script>






<?php 

//if there are login errors, keep the modal up and in login mode
if (isset($_SESSION["errors_login"])) {
  echo '<script> showLogin(); </script>';
  unset($_SESSION["errors_login"]);
}
if (isset($_SESSION["errors_signup"])) {
  echo '<script> showSignup(); </script>';
  unset($_SESSION["errors_signup"]);
}
if (isset($_SESSION["forgot_password_response"])) {
  echo '<script> showForgotPassword(); </script>';
  unset($_SESSION["forgot_password_response"]);
}

//if the user wants to do something that needs a login, pull up the login modal
if(isset($_SESSION["requestLogin"]) && !isset($_SESSION["user_id"])) {
  echo '<script> showLogin(); </script>';
  unset($_SESSION["requestLogin"]);
}

function loginCorner() {
  if (!isset($_SESSION['user_id'])) {
    echo '<li><a onclick=showLogin()>LOG IN</a><li>';
  } else {
    echo '<li><a href="/customer/account.php?show=parts">ACCOUNT</a><li>';
  }
}

function shoppingCart() {
  if (isset($_SESSION['user_id'])) {
    echo '<a class="cartButton" href="/customer/cart.php"><img src="/resources/symbols/cart-shopping-solid-full.svg"></a>';
  }
}

?>