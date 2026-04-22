     <?php
     error_reporting(E_ALL);
     ini_set('display_errors', 1);

     $dsn = "mysql:host=localhost;port=3306;dbname=secure_login;charset=utf8mb4";
     $dbUser = "root";
     $dbPass = "";

     try {
         $pdo = new PDO($dsn, $dbUser, $dbPass);
         $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
         echo "✅ Database connection successful!";
     } catch (PDOException $e) {
         echo "❌ Database error: " . $e->getMessage();
     }
     ?>