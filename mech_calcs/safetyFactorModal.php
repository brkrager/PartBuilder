<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';

    if(!isset($_SESSION['safetyFactor'])) { $_SESSION['safetyFactor'] = 2.0; }

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if(isset($_POST['safetyFactorAccept'])) {
            $_SESSION['safetyFactor'] = floatval($_POST["safetyFactor"]);
        }
        $redirect = "Location: " . ($_POST["redirect_SFmodal"] ?? "/index.php");
        header($redirect);
        die();
    }
?>

<div id="safetyFactorModal" class="modal" style="display:none">
  <div class="modalContent">
      <h3>Safety Factor</h3>
      <form method="post" action="/mech_calcs/safetyFactorModal.php">
          <input type="hidden" name="redirect_SFmodal" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
          <input type="number" min="1.0" step="0.1" name="safetyFactor" value="<?= htmlspecialchars($_SESSION['safetyFactor']) ?>">
          <div>
            <button type="button" name="safetyFactorCancel" onclick="hideSFmodal();">CANCEL</button>
            <button type="submit" name="safetyFactorAccept" onclick="hideSFmodal();">CHANGE</button>
          </div>
      </form>
      <section class="textWall">
      <p>Safety Factor (AKA Factor of Safety) isn't technically about safety; it's the ratio of how strong the material 
        is over how strong it needs to be. A Safety Factor of 1 means the part is expected to bend or break right at the 
        maximum load, with ZERO margin for error. Engineers use Safety Factor to build in some margin for unavoidable 
        uncertainties, such as:</p>
        <ul class="listNoSpace">
            <li>The material is weaker than advertised</li>
            <li>Part tolerances</li>
            <li>Excessive impact and fatigue</li>
            <li>Surface imperfections causing stress concentrations</li>
            <li>Effects of temperature, corrosion, wear, and aging</li>
          </ul>
        <p>The following table has some loose guidelines for various applications. Be sure to check with any regulatory bodies 
        for your specific field. </p>
        </section>
        <table class="plainTable">
            <tr><th>Application</th><th>Typical Safety Factor</th></tr>
            <tr><td>Aerospace</td><td>1.2-4.0</td></tr>
            <tr><td>Automotive</td><td>2.5-3.0</td></tr>
            <tr><td>Buildings</td><td>2.0-3.0</td></tr>
            <tr><td>Consumer Products</td><td>1.5-2.5</td></tr>
            <tr><td>Industrial Equipment</td><td>3.0-4.0</td></tr>
            <tr><td>Medical Equipment</td><td>2.5-4.5</td></tr>
            <tr><td>Pressure Vessels</td><td>3.5-6.0</td></tr>
        </table>
      
  </div>
</div>

<script>
  function hideSFmodal() {
    document.getElementById("safetyFactorModal").style.display = "none";
  }
  function showSFmodal() {
    document.getElementById("safetyFactorModal").style.display = "flex";
  }
</script>





