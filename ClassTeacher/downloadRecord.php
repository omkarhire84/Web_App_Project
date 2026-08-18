<?php
error_reporting(0);
include '../Includes/dbcon.php';
include '../Includes/session.php';

// Set the correct timezone (replace 'Asia/Kolkata' with your timezone)
date_default_timezone_set('Asia/Kolkata'); // Example for Indian Standard Time (IST)

// Check if a report type is selected
if (isset($_POST['report_type'])) {
    $reportType = $_POST['report_type'];
    $dateTaken = date("d-m-Y");
    $filename = "Attendance Report";

    // Determine the date range based on the report type
    switch ($reportType) {
        case 'today':
            $startDate = $dateTaken;
            $endDate = $dateTaken;
            $dateCondition = "dateTimeTaken = '$dateTaken'";
            $filename .= " - Today";
            break;
        case 'weekly':
            $startDate = date("d-m-Y", strtotime("-7 days"));
            $endDate = $dateTaken;
            $dateCondition = "dateTimeTaken BETWEEN '$startDate' AND '$endDate'";
            $filename .= " - Weekly";
            break;
        case 'monthly':
            $startDate = date("01-m-Y");
            $endDate = $dateTaken;
            $dateCondition = "dateTimeTaken BETWEEN '$startDate' AND '$endDate'";
            $filename .= " - Monthly";
            break;
        default:
            die("Invalid report type!");
    }

    // Fetch attendance data
    $query = "SELECT tblattendance.Id, tblattendance.status, tblattendance.dateTimeTaken, tblclass.className,
              tblclassarms.classArmName, tblsessionterm.sessionName, tblsessionterm.termId, tblterm.termName,
              tblstudents.firstName, tblstudents.lastName, tblstudents.otherName, tblstudents.admissionNumber
              FROM tblattendance
              INNER JOIN tblclass ON tblclass.Id = tblattendance.classId
              INNER JOIN tblclassarms ON tblclassarms.Id = tblattendance.classArmId
              INNER JOIN tblsessionterm ON tblsessionterm.Id = tblattendance.sessionTermId
              INNER JOIN tblterm ON tblterm.Id = tblsessionterm.termId
              INNER JOIN tblstudents ON tblstudents.admissionNumber = tblattendance.admissionNo
              WHERE $dateCondition
              AND tblattendance.classId = '$_SESSION[classId]' 
              AND tblattendance.classArmId = '$_SESSION[classArmId]'";

    $rs = $conn->query($query);

    // Set headers for download
    header("Content-type: application/octet-stream");
    header("Content-Disposition: attachment; filename=" . $filename . ".xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    // Start HTML table
    echo '<table border="1">
            <thead>
                <tr>
                    <th>#</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Other Name</th>
                    <th>Admission No</th>
                    <th>Class</th>
                    <th>Class Arm</th>
                    <th>Status</th>
                    <th>Percentage</th>
                    <th>Session</th>
                    <th>Term</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>';

    $cnt = 1;
    while ($row = $rs->fetch_assoc()) {
        $admissionNumber = $row['admissionNumber'];

        // Calculate attendance percentage for the student
        $totalQuery = "SELECT COUNT(*) as totalDays FROM tblattendance 
                       WHERE admissionNo = '$admissionNumber' 
                       AND classId = '$_SESSION[classId]' 
                       AND classArmId = '$_SESSION[classArmId]' 
                       AND dateTimeTaken BETWEEN '$startDate' AND '$endDate'";
        $totalResult = $conn->query($totalQuery);
        $totalRow = $totalResult->fetch_assoc();
        $totalDays = $totalRow['totalDays'];

        $presentQuery = "SELECT COUNT(*) as presentDays FROM tblattendance 
                         WHERE admissionNo = '$admissionNumber' 
                         AND classId = '$_SESSION[classId]' 
                         AND classArmId = '$_SESSION[classArmId]' 
                         AND status = '1' 
                         AND dateTimeTaken BETWEEN '$startDate' AND '$endDate'";
        $presentResult = $conn->query($presentQuery);
        $presentRow = $presentResult->fetch_assoc();
        $presentDays = $presentRow['presentDays'];

        $percentage = ($totalDays > 0) ? round(($presentDays / $totalDays) * 100, 2) : 0;

        // Set status and color
        if ($row['status'] == '1') {
            $status = "Present";
            $colour = "#00FF00";
        } else {
            $status = "Absent";
            $colour = "#FF0000";
        }

        // Output table row
        echo '<tr>
                <td>' . $cnt . '</td>
                <td>' . $row['firstName'] . '</td>
                <td>' . $row['lastName'] . '</td>
                <td>' . $row['otherName'] . '</td>
                <td>' . $row['admissionNumber'] . '</td>
                <td>' . $row['className'] . '</td>
                <td>' . $row['classArmName'] . '</td>
                <td style="background-color:' . $colour . '">' . $status . '</td>
                <td>' . $percentage . '%</td>
                <td>' . $row['sessionName'] . '</td>
                <td>' . $row['termName'] . '</td>
                <td>' . $startDate . ' to ' . $endDate . '</td>
              </tr>';
        $cnt++;
    }

    // End HTML table
    echo '</tbody></table>';
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link href="img/logo/attnlg.jpg" rel="icon">
    <title>Download Reports</title>
    <link href="../vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
    <link href="css/ruang-admin.min.css" rel="stylesheet">
</head>
<body id="page-top">
    <div id="wrapper">
        <!-- Sidebar -->
        <?php include "Includes/sidebar.php"; ?>
        <!-- Sidebar -->
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <!-- TopBar -->
                <?php include "Includes/topbar.php"; ?>
                <!-- Topbar -->
                <!-- Container Fluid-->
                <div class="container-fluid" id="container-wrapper">
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Download Attendance Reports</h1>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="./">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Download Reports</li>
                        </ol>
                    </div>
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="card mb-4">
                                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                    <h6 class="m-0 font-weight-bold text-primary">Select Report Type</h6>
                                </div>
                                <div class="card-body">
                                    <form method="post">
                                        <div class="form-group">
                                            <button type="submit" name="report_type" value="today" class="btn btn-primary btn-block">
                                                Today's Report
                                            </button>
                                        </div>
                                        <div class="form-group">
                                            <button type="submit" name="report_type" value="weekly" class="btn btn-success btn-block">
                                                Weekly Report
                                            </button>
                                        </div>
                                        <div class="form-group">
                                            <button type="submit" name="report_type" value="monthly" class="btn btn-info btn-block">
                                                Monthly Report
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!---Container Fluid-->
            </div>
            <!-- Footer -->
            <?php include "Includes/footer.php"; ?>
            <!-- Footer -->
        </div>
    </div>
    <!-- Scroll to top -->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>
    <script src="../vendor/jquery/jquery.min.js"></script>
    <script src="../vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="../vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/ruang-admin.min.js"></script>
</body>
</html>