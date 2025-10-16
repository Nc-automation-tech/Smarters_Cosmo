<?php
include ('includes/header.php');

$table_name = 'user';
$page = 'user.php';
$res = $db->select($table_name, '*', '', '');

if(isset($_POST['submit'])){
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $updateData = ['username' => $username];
        if (!empty($password)) {
                $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $db->update($table_name, $updateData, 'id = :id',[":id" => 1]);
        session_regenerate_id();
        $_SESSION['loggedin'] = true;
        $_SESSION['name'] = $username;
        echo "<script>window.location.href='".$page."?status=1'</script>";
}

?>
    	<div class="col-md-6 mx-auto ctmain-table">
			<div class="card-body">
				<div class="card ctcard">
					<div class="card-header card-header-warning">
                        <center>
                            <h2><i class="icon icon-user"></i> Atualizar credenciais</h2>
                        </center>
                    </div>
					<div class="alert alert-info alert-dismissible" role="alert">
						<center>
							<h3 style="color:black!important">Do <strong style="color:black!important">not</strong> use <em>admin</em> for username or password!</h3>
						</center>
					</div>

					<div class="card-body">
						<form  method="post">

							<div class="form-group ctinput">
								<div class="form-group form-float form-group-lg">
                                    <div class="form-line">
                                        <label class="form-label">Nome de usuário</label>
                                                                                <input type="text" class="form-control" name="username" value="<?=htmlspecialchars($res[0]['username'], ENT_QUOTES, 'UTF-8') ?>">
									</div>
								</div>
							</div>

							<div class="form-group ctinput">
								<div class="form-group form-float form-group-lg">
                                    <div class="form-line">
                                        <label class="form-label">Senha</label>
                                                                                <input type="password" class="form-control" name="password" placeholder="Informe uma nova senha para atualizar">
                                                                                <small class="form-text text-muted">Deixe em branco para manter a senha atual.</small>
									</div>
								</div>
							</div>

							<hr>

							<center>
								<button type="submit" name="submit" class="btn btn-info">
									<i class="icon icon-check"></i>Atualizar credenciais
								</button>
							</center>
						</form>
					</div>
				</div>
			</div>
		</div>


<?php include ('includes/footer.php'); ?>

</body>
</html>