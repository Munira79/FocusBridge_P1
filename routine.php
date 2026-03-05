<?php
$resultRows = [];
$timeHeaders = [];

if(isset($_POST['generate'])){

    $batch   = $_POST['batch'];
    $section = $_POST['section'];

    if (($handle = fopen("routine.csv", "r")) !== FALSE) {

        $rowNumber = 0;

        while (($data = fgetcsv($handle, 2000, ",")) !== FALSE) {

            // Skip first 3 title rows
            if($rowNumber < 3){
                $rowNumber++;
                continue;
            }

            // Row 3 = Header row (contains time slots)
            if($rowNumber == 3){
                $timeHeaders = $data;
                $rowNumber++;
                continue;
            }

            // Skip empty rows
            if(empty($data[1])) {
                $rowNumber++;
                continue;
            }

            // Batch = column 1
            // Section = column 2
            if(trim($data[1]) == $batch && trim($data[2]) == $section){
                $resultRows = $data;
            }

            $rowNumber++;
        }

        fclose($handle);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Routine Generator</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{
    background: linear-gradient(135deg,#4e73df,#1cc88a);
    min-height:100vh;
}
.card{
    border-radius:15px;
}
.table th{
    background:#4e73df;
    color:white;
}
.title{
    font-weight:bold;
}
.footer{
    margin-top:40px;
    text-align:center;
    color:white;
}
</style>
</head>

<body>

<div class="container py-5">

<div class="row justify-content-center">
<div class="col-md-10">

<div class="card shadow-lg p-4">

<h2 class="text-center text-primary mb-4 title">
Routine Generator
</h2>

<form method="POST">

<div class="row mb-3">

<div class="col-md-6">
<label class="form-label">Select Batch</label>
<input type="text" name="batch" class="form-control" placeholder="Enter Batch (e.g., 68)" required>
</div>

<div class="col-md-6">
<label class="form-label">Select Section</label>
<input type="text" name="section" class="form-control" placeholder="Enter Section (e.g., A)" required>
</div>

</div>

<div class="d-grid">
<button type="submit" name="generate" class="btn btn-primary btn-lg">
Generate Routine
</button>
</div>

</form>
</div>

<?php if(isset($_POST['generate'])): ?>

<div class="card shadow-lg mt-4 p-4">

<h4 class="text-center text-success mb-3">
Generated Routine for Batch <?= htmlspecialchars($batch) ?> - Section <?= htmlspecialchars($section) ?>
</h4>

<?php if(!empty($resultRows)): ?>

<div class="table-responsive">
<table class="table table-bordered text-center">

<thead>
<tr>
<?php
// Start from column 3 (skip Sunday, Batch, Section)
for($i = 3; $i < count($timeHeaders); $i++){

    // Skip BREAK column
    if(strtoupper(trim($timeHeaders[$i])) == "BREAK") continue;

    echo "<th>".$timeHeaders[$i]."</th>";
}
?>
</tr>
</thead>

<tbody>
<tr>
<?php
for($i = 3; $i < count($resultRows); $i++){

    if(strtoupper(trim($timeHeaders[$i])) == "BREAK") continue;

    echo "<td>".($resultRows[$i] ?: "-")."</td>";
}
?>
</tr>
</tbody>

</table>
</div>

<?php else: ?>

<div class="alert alert-danger text-center">
No Routine Found for This Batch & Section
</div>

<?php endif; ?>

</div>

<?php endif; ?>

</div>
</div>

<div class="footer">
© <?php echo date("Y"); ?> Routine Generator | Developed by Munira
</div>

</div>

</body>
</html>