<?php

require_once 'databaseConnection.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (
        !empty($_POST['jobNumber']) && !empty($_POST['jobDate']) && !empty($_POST['registerNumber']) &&
        !empty($_POST['year']) && !empty($_POST['millage']) && !empty($_POST['vehicleBrand']) &&
        !empty($_POST['vehicleModel']) && !empty($_POST['vehicleColour']) &&
        !empty($_POST['vinNumber']) && !empty($_POST['customerName']) && !empty($_POST['contactNumber']) &&
        !empty($_POST['jobCardStatus']) && isset($_POST['fuelBattery']) && isset($_POST['powerValue']) && isset($_POST['dateTimeIn'])
    ) {
        // Handle multiple purposes
        $purposeAll = isset($_POST['purpose']) && is_array($_POST['purpose']) ? implode(", ", $_POST['purpose']) : null;

        // Assigning values to variables
        $job_number = $_POST['jobNumber'];
        $job_date = $_POST['jobDate'];
        $register_number = $_POST['registerNumber'];
        $year = (int)$_POST['year'];
        $millage = $_POST['millage'];
        $vehicle_brand = $_POST['vehicleBrand'];
        $vehicle_model = $_POST['vehicleModel'];
        $vehicle_colour = $_POST['vehicleColour'];
        $vin_number = $_POST['vinNumber'];
        $customer_name = $_POST['customerName'];
        $contact_number = $_POST['contactNumber'];
       $fuelBatteryType = ucfirst(strtolower(trim($_POST['fuelBattery'])));
        $powerValue = (int)$_POST['powerValue'];
        $dateTimeIn = $_POST['dateTimeIn'];
        $jobCardStatus = $_POST['jobCardStatus'];

        // Optional Fields (set NULL if empty)
        $customer_address = !empty($_POST['customerAddress']) ? $_POST['customerAddress'] : null;
        $reported_defects = !empty($_POST['reportedDefects']) ? $_POST['reportedDefects'] : null;
        $completed_action = !empty($_POST['completedAction']) ? $_POST['completedAction'] : null;
        $dateTimeOut = !empty($_POST['dateTimeOut']) ? $_POST['dateTimeOut'] : null;
        $engine_number = !empty($_POST['engineNumber']) ? $_POST['engineNumber'] : null;
        $contactPerson = !empty($_POST['contactPerson']) ? $_POST['contactPerson'] : null;
        $personContactNumber = !empty($_POST['personContactNumber']) ? $_POST['personContactNumber'] : null;
        $technicianName = !empty($_POST['technicianName']) ? $_POST['technicianName'] : null;
        $supervisor = !empty($_POST['supervisor']) ? $_POST['supervisor'] : null;
        $customerVAT = !empty($_POST['customerVAT']) ? $_POST['customerVAT'] : null;

        // Validate fuelBatteryType
        if (!in_array($fuelBatteryType, ['Fuel', 'Battery'])) {
            echo "Invalid fuel/battery type.";
            exit;
        }
        
            // Validate VIN Number (exactly 17 alphanumeric characters)
    if (!preg_match("/^[A-Za-z0-9]{17}$/", $vin_number)) {
        die("Error: VIN Number must be exactly 17 characters long and contain only letters and numbers.");
    }

        // Database connection
        $mysqli = db_connect();
        if (!$mysqli) {
            echo json_encode(["status" => "error", "message" => "Database connection failed: " . $mysqli->connect_error]);
            exit;
        }

        // Prepared SQL statement
        $stmt = $mysqli->prepare("INSERT INTO `customerField`
        (`job_number`, `job_date`, `register_number`, `year`, `millage`, `vehicle_brand`, `dateTimeIn`, `dateTimeOut`, `vehicle_model`, `vehicle_colour`, `engine_number`, `vin_number`, `purposeAll`, `fuelBatteryType`, `powerValue`,
        `customer_name`, `customer_address`, `contact_number`, `reported_defects`, `completed_action`, `jobCardStatus`, `contactPerson`, `personContactNumber`, `technicianName`, `supervisor`, `imageOfCar`, `customerVAT`
        ) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if (!$stmt) {
            echo "Error preparing statement: " . $mysqli->error;
            exit;
        }

        // Handle image uploads with validation for JPG and PNG formats
        function uploadImage($file, $folder, $maxFileSize)
        {
            // Check file size
            if ($file['size'] > $maxFileSize) {
                echo "File is too large. Maximum file size is " . ($maxFileSize / (1024 * 1024)) . " MB.";
                return null;
            }

            // Validate MIME type using finfo_file
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $fileType = finfo_file($finfo, $file["tmp_name"]);
            finfo_close($finfo);

            // Get file extension
            $fileExtension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

            // Allowed formats: JPG, PNG
            $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

            if (!isset($allowedTypes[$fileType]) || $allowedTypes[$fileType] !== $fileExtension) {
                echo "Only JPG and PNG images are allowed.";
                return null;
            }

            // Generate unique file name
            $fileName = uniqid() . '_' . basename($file["name"]);
            $target_file = $folder . '/' . $fileName;

            // Move uploaded file
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                return substr($target_file, 3); // Remove first 3 chars (../) for DB storage
            }

            return null;
        }

        // Image folder and size settings
        $image_folder = '../carDocuments/carImages';
        if (!file_exists($image_folder)) {
            mkdir($image_folder, 0755, true);
        }
        $maxFileSize = 4 * 1024 * 1024; // 4MB limit

        // Validate and upload images
        $imageOfCar = !empty($_FILES["imageOfCar"]["name"]) ? uploadImage($_FILES["imageOfCar"], $image_folder, $maxFileSize) : null;

        // Bind parameters and execute statement
        $stmt->bind_param(
            "sssissssssssssisssssssssssi",
            $job_number,
            $job_date,
            $register_number,
            $year,
            $millage,
            $vehicle_brand,
            $dateTimeIn,
            $dateTimeOut,
            $vehicle_model,
            $vehicle_colour,
            $engine_number,
            $vin_number,
            $purposeAll,
            $fuelBatteryType,
            $powerValue,
            $customer_name,
            $customer_address,
            $contact_number,
            $reported_defects,
            $completed_action,
            $jobCardStatus,
            $contactPerson,
            $personContactNumber,
            $technicianName,
            $supervisor,
            $imageOfCar,
            $customerVAT
        );

        if ($stmt->execute()) {
            header("Location: ../customer.php");
            exit;
        } else {
            echo "Error inserting record: " . $stmt->error;
        }

        // Close statement and database connection
        $stmt->close();
        $mysqli->close();
    } else {
        echo "All required fields must be filled.";
    }
} else {
    echo "Invalid request method.";
}
