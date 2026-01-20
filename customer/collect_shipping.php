<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
    require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_view.php';

    //This page only gets used if the order total comes to $0
    //Need to get shipping address and otherwise bypass the payment gateway

    if(!isset($_SESSION['user_id'])) { 
        //user not logged in - this page doesn't make much sense
        header("Location: ../index.php");
        die();
    }

    if (empty($_SESSION['allow_shipping_form'])) {
        // Not allowed to access this page directly
        header("Location: ../materials.php");
        die();
    }

    


    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        //this section mimics stripe_webhook.php
        $orderID = $_SESSION['orderID'];
        $paymentStatus = 'paid';
        $shippingDetails = [];
        $shippingDetails['email'] = $_SESSION['user_email'];
        $shippingDetails['businessName'] = '';
        $shippingDetails['individualName'] = trim($_POST['name'] ?? '');
        $shippingDetails['shippingName'] = trim($_POST['name'] ?? '');
        $shippingDetails['address']['city'] = trim($_POST['city'] ?? '');
        $shippingDetails['address']['line1'] = trim($_POST['address1'] ?? '');
        $shippingDetails['address']['line2'] = trim($_POST['address2'] ?? '');
        $shippingDetails['address']['state'] = trim($_POST['state'] ?? '');
        $shippingDetails['address']['country'] = trim($_POST['country'] ?? 'US');
        $shippingDetails['address']['postal_code'] = trim($_POST['postal_code'] ?? '');

        $missing = [];
        foreach (['line1','city','state','postal_code','country'] as $key) {
            if ($shippingDetails['address'][$key] === '') $missing[] = $key;
        }
        if ($shippingDetails['shippingName'] === '') $missing[] = $key;

        if (empty($missing)) {
            $stripeDetails = json_encode($shippingDetails);
            require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
            modifyOrderPostStripe($pdo, $orderID, $paymentStatus, $stripeDetails);
            unset($_SESSION['allow_shipping_form']);
            header("Location: ../customer/placeOrder.php?session_id=0");
            exit;
        } else {
            $_SESSION['checkoutErrors']['incompleteShipping'] = "Please complete all required fields.";
        }
    }

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <link rel="stylesheet" href="/CSS/customer.css">
    <script src="../JS/partBuilder.js"></script>
</head>
<body>

    <!-- Common Header -->
    <?php 
    include_once $_SERVER['DOCUMENT_ROOT']."/header.php";
    ?>
    

    <main>
        <div class="centeredDiv">
            <div>
                <h1>CHECKOUT</h1>
                <?php display_checkoutErrors() ?>
                <p>There is no charge for this order - we just need your shipping address. We currently only ship to US addresses.</p>
                <div class="centeredDiv">
                    <div class="partCard">
                        <form method="POST" id="shippingForm" novalidate>
                            <label for="name">Full Name*</label>
                            <input type="text" id="name" name="name" required>

                            <label for="address1">Address Line 1*</label>
                            <input type="text" id="address1" name="address1" required>

                            <label for="address2">Address Line 2</label>
                            <input type="text" id="address2" name="address2">

                            <label for="city">City*</label>
                            <input type="text" id="city" name="city" required>

                            <label for="state">State / Province*</label>
                            <select id="state" name="state" required></select>

                            <label for="postal_code">ZIP / Postal Code*</label>
                            <input type="text" id="postal_code" name="postal_code" required pattern="^[0-9]{5}(-[0-9]{4})?$" title="Enter a valid 5-digit ZIP code">

                            <label for="country">Country*</label>
                            <select id="country" name="country" required>
                                <option value="US" selected>United States</option>
                            </select>

                            <button type="submit">Submit Order</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </main>
    


<script>
  // --- Dynamically populate U.S. states ---
  const states = {
    "AL": "Alabama","AK": "Alaska","AZ": "Arizona","AR": "Arkansas","CA": "California",
    "CO": "Colorado","CT": "Connecticut","DE": "Delaware","FL": "Florida","GA": "Georgia",
    "HI": "Hawaii","ID": "Idaho","IL": "Illinois","IN": "Indiana","IA": "Iowa","KS": "Kansas",
    "KY": "Kentucky","LA": "Louisiana","ME": "Maine","MD": "Maryland","MA": "Massachusetts",
    "MI": "Michigan","MN": "Minnesota","MS": "Mississippi","MO": "Missouri","MT": "Montana",
    "NE": "Nebraska","NV": "Nevada","NH": "New Hampshire","NJ": "New Jersey","NM": "New Mexico",
    "NY": "New York","NC": "North Carolina","ND": "North Dakota","OH": "Ohio","OK": "Oklahoma",
    "OR": "Oregon","PA": "Pennsylvania","RI": "Rhode Island","SC": "South Carolina","SD": "South Dakota",
    "TN": "Tennessee","TX": "Texas","UT": "Utah","VT": "Vermont","VA": "Virginia","WA": "Washington",
    "WV": "West Virginia","WI": "Wisconsin","WY": "Wyoming"
  };
  const stateSelect = document.getElementById('state');
  for (const [abbr, name] of Object.entries(states)) {
      const opt = document.createElement('option');
      opt.value = abbr;
      opt.textContent = `${abbr} - ${name}`;
      stateSelect.appendChild(opt);
  }

  // --- Client-side ZIP validation feedback ---
  const form = document.getElementById('shippingForm');
  form.addEventListener('submit', e => {
      const zip = document.getElementById('postal_code');
      if (!zip.checkValidity()) {
          alert('Please enter a valid 5-digit ZIP code.');
          e.preventDefault();
      }
  });
  </script>


</body>
</html>

