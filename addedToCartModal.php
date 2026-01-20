<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    unset($_SESSION['requestAddedToCartModal']);

    if(isset($_POST['viewCartButton'])) {
        header("Location: /customer/cart.php");
        die();
    } else {
        $redirect = "Location: " . ($_POST["redirect_addToCart"] ?? "/index.php");
        header($redirect);
        die();
    }
}


if (isset($_SESSION['requestAddedToCartModal'])) :
?>

<div id="addedToCartModal" class="modal" style="display:flex">
  <div class="modalContent">
    <div>
        <p>Added to Cart!</p>
        <form method="post" action="/addedToCartModal.php">
          <input type="hidden" name="redirect_addToCart" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
          <button name="viewCartButton">View Cart</button>
          <button name="dismissButton">Dismiss</button>
        </form>
    </div>
  </div>
</div>

<?php 
  endif;
?>






