<?php
include('includes/functions.php');
$table_name = "user";

$log_check = $db->select($table_name, '*', 'id = :id', '', [':id' => 1]);
$loggedinuser = !empty($log_check) ? $log_check[0]['username'] : null;

if (!empty($loggedinuser) && isset($_SESSION['name']) && $_SESSION['name'] === $loggedinuser) {
    header("Location: main.php");
    exit;
}

$defaultPassword = password_hash('admin', PASSWORD_DEFAULT);
$data = ['id' => '1','username' => 'admin','password' => $defaultPassword,];
$db->insertIfEmpty($table_name, $data);

$error_message = "";
if (isset($_POST["login"])){
    $username = trim($_POST["username"] ?? '');
    $userData = $db->select($table_name, '*', 'username = :username', '', [':username' => $username]);
    if ($userData) {
        $storedPassword = $userData[0]['password'];
        $enteredPassword = $_POST["password"] ?? '';
        $isValid = password_verify($enteredPassword, $storedPassword);

        if (!$isValid && password_get_info($storedPassword)['algo'] === 0 && hash_equals($storedPassword, $enteredPassword)) {
            $newHash = password_hash($enteredPassword, PASSWORD_DEFAULT);
            $db->update($table_name, ['password' => $newHash], 'id = :id', [':id' => $userData[0]['id']]);
            $storedPassword = $newHash;
            $isValid = true;
        }

        if ($isValid) {
            session_regenerate_id();
            $_SESSION['loggedin'] = TRUE;
            $_SESSION['name'] = $_POST['username'];
            if ($_POST['username'] == 'admin'){
                header('Location: user.php');
                exit;
            }else{
                header('Location: main.php');
                exit;
            }
        }else{
            $error_message = "Incorrect password. Please try again.";
        }
    }else{
        $error_message = "Username not found. Please check your credentials.";
    }
    $db->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="MIDIA DIGITALVS">
    <link rel="icon" type="image/x-icon" href="./img/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="./img/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="./img/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./img/favicon-16x16.png">
    <link rel="manifest" href="./img/site.webmanifest">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="./css/css.css">
    <title>MIDIA DIGITALVS V3 Panel</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Oswald&display=swap');
        *
        {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Oswald', sans-serif;
        }
        body
        {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: radial-gradient(ellipse at bottom, #1b2735 0%, #090a0f 100%);
        }
        .form
        {
            position: relative;
            background: radial-gradient(ellipse at bottom, #1b2735 0%, #090a0f 100%);
            border: 1px solid #000;
            width: 350px;
            padding: 40px 40px 60px;
            border-radius: 10px;
            text-align: center;
        }
        .form::before
        {
            content: '';
            position: absolute;
            top: -2px;
            right: -2px;
            bottom: -2px;
            left: -2px;
            background: linear-gradient(315deg,#e91e63,#5d02ff);
            z-index: -1;
            transform: skew(2deg,1deg);
            border-radius: 10px;
        }
        .form h2
        {
            color: #fff;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 5px;
        }
        .form .input
        {
            margin-top: 40px;
            text-align: left;
        }
        .form .input .inputBox
        {
            margin-top: 10px;
        }
        .form .input .inputBox label
        {
            display: block;
            color: #fff;
            margin-bottom: 5px;
            font-size: 18px;
            letter-spacing: 1px;
        }
        .form .input .inputBox input
        {
            position: relative;
            width: 100%;
            height: 40px;
            border: none;
            outline: none;
            padding: 5px 15px;
            background:linear-gradient(315deg,#e91e63,#5d02ff) ;
            color: #fff;
            font-size: 18px;
            border-radius: 10px;
        }
        .form .input .inputBox input[type="submit"]
        {
            cursor: pointer;
            margin-top: 20px;
            letter-spacing: 1px;
        }
        .form .input .inputBox input[type="submit"]:hover
        {
            background:linear-gradient(315deg,#5d02ff,#e91e63) ;
        }
        .form .input .inputBox input[type="submit"]:active
        {
            color: rgba(255, 255, 255, 0.521);
            background:linear-gradient(315deg,#e91e6271,#5f02ff8c) ;
        }
        .forgot
        {
            margin-top: 10px;
            color: #fff;
            font-size: 14px;
            letter-spacing: 1px;
        }
        .forgot a
        {
            color: #ff0800;
        }
        .social
        {
            margin-top: 30px;
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
        }
        .social a
        {
            width: 48%;
            border-radius: 20px;
            margin-bottom: 15px;
            padding: 10px;
            background: transparent;
            border: 3px solid #222;
            outline: none;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            text-decoration: none;
        }
        .social a:hover
        {
            background: linear-gradient(315deg,#326cd6,#5d02ff);
        }
        .social a:active
        {
            background:linear-gradient(315deg,#5d02ff,#e91e63)
        }
    </style>
</head>

<body>
    <div class="form">
        <img src="img/logopainel.png" alt="Logo" style="width: 150px; margin-bottom: 20px;">
        <form method="post">
            <div class="input">
                <div class="inputBox">
                    <label for="username">Nome de usuário</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="inputBox">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="inputBox">
                    <input type="submit" name="login" value="Entrar"> 
                </div>
            </div>
        </form>
        <div class="social">
            <a href="apkaqui/ANDROID-TV.apk" target="_blank">Aplicativo Tv</a>
            <a href="apkaqui/ANDROIDVS.apk" target="_blank">Aplicativo Celular</a>

</body>
</html>
