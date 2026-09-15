<?php
//Active session time in minutes
//session_cache_expire(460);
require_once './Controller/helpers/EmailController.php';
require_once './Controller/helpers/PasswordController.php';

require_once "./Model/Connection.php";
require_once "./Model/Methods/StudentMethods.php";
require_once "./Model/Entities/Student.php";
require_once "./Model/Methods/TeacherMethods.php";
require_once "./Model/Entities/Teacher.php";
require_once "./Model/Methods/StaffMethods.php";
require_once "./Model/Entities/Staff.php";
require_once './Model/Methods/SectionMethods.php';
require_once './Model/Methods/SpecialtyMethods.php';
require_once './Model/Methods/PasswordResetMethods.php';
require_once './Model/Entities/Section.php';
require_once './Model/Entities/Specialty.php';

class IndexController
{
	public function Index()
	{
		require_once "./View/views/Login.php";
	}

	public function ResetPasswordView()
	{
		$token = $this->requestToken($_GET);
		$passwordResetMethods = new PasswordResetMethods();
		$validToken = $token != '' && $passwordResetMethods->Find($token) != null;
		$error = isset($_GET['alerta']) ? $_GET['alerta'] : null;

		header('Referrer-Policy: no-referrer');
		header('Cache-Control: no-store');
		require_once "./View/views/ResetPassword.php";
	}

	//Emails a reset link. The answer is the same whether or not the account exists.
	public function ResetPassword()
	{
		$email = isset($_POST["correo"]) && is_string($_POST["correo"]) ? trim($_POST["correo"]) : '';

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			header("Location: ./?alerta=errorRestablecerContra");
			return;
		}

		foreach (array('staff', 'teacher', 'student') as $type) {
			$user = $this->userMethods($type)->FindByEmail($email);
			if ($user == null || $user->getStatus() != 1) continue;

			$passwordResetMethods = new PasswordResetMethods();
			$token = $passwordResetMethods->Create($type, $user->getId());
			if ($token != null) {
				$emailTemplate = new EmailController();
				$emailTemplate->PasswordResetEmail($user->getEmail(), $token, $user->getName(), $user->getFirstLastName());
			}
			break;
		}

		header("Location: ./?alerta=enlaceEnviado");
	}

	//Sets the new password chosen from a reset link
	public function ConfirmResetPassword()
	{
		$token = $this->requestToken($_POST);
		$password = isset($_POST['contrasena']) && is_string($_POST['contrasena']) ? $_POST['contrasena'] : '';
		$confirmation = isset($_POST['confirmacion']) && is_string($_POST['confirmacion']) ? $_POST['confirmacion'] : '';

		$passwordResetMethods = new PasswordResetMethods();
		$reset = $token != '' ? $passwordResetMethods->Find($token) : null;

		if ($reset != null && (strlen($password) < 8 || $password !== $confirmation)) {
			$error = strlen($password) < 8 ? 'corta' : 'distintas';
			header("Location: ./?" . http_build_query(array('controller' => 'Index', 'action' => 'ResetPasswordView', 'token' => $token, 'alerta' => $error)));
			return;
		}

		if ($reset != null) {
			$methods = $this->userMethods($reset['TIPO']);
			$user = $methods->Find($reset['IDUSUARIO']);
			if ($user != null && $user->getStatus() == 1 && $passwordResetMethods->Consume($token)) {
				if ($methods->UpdatePassword(password_hash($password, PASSWORD_DEFAULT), $user->getId())) {
					header("Location: ./?alerta=success");
					return;
				}
			}
		}

		header("Location: ./?controller=Index&action=ResetPasswordView");
	}

	//Only well-formed tokens are accepted
	private function requestToken($source)
	{
		$token = isset($source['token']) && is_string($source['token']) ? $source['token'] : '';
		return preg_match('/^[0-9a-f]{64}$/D', $token) ? $token : '';
	}

	private function userMethods($type)
	{
		if ($type == 'staff') return new StaffMethods();
		if ($type == 'teacher') return new TeacherMethods();
		return new StudentMethods();
	}

	public function Logout()
	{
		session_destroy();
		header("Location: ./");
	}

	public function MyAccount()
	{
		require_once("./View/views/MyAccount.php");
	}

	public function Login()
	{
		$staffMethods = new StaffMethods();
		$studentMethods = new StudentMethods();
		$teacherMethods = new TeacherMethods();
		$_SESSION['perfiles'] = null;


		if (isset($_POST['correo']) && isset($_POST['contrasena'])) {
			$email = $_POST['correo'];
			$password = $_POST['contrasena'];

			$allStaff = $staffMethods->FindAll();
			if (isset($allStaff)) {
				foreach ($allStaff as $f) {
					if ($f->getEmail() == $email && password_verify($password, $f->getPassword()) && $f->getStatus() == 1) {
						$_SESSION['usuario'] = array(
							'Nombre' => $f->getName(),
							'Id' => $f->getId(),
							'PrimerApellido' => $f->getFirstLastName(),
							'SegundoApellido' => $f->getSecondLastName(),
							'Correo' => $f->getEmail()
						);
						if ($f->getProfile() == 1) {
						$_SESSION['usuario'] += array('Perfil' => 'Administrador');
						$_SESSION['perfiles']  = 'admin';
						header('Location: ./?dir=admin&controller=AdminStatistics&action=Index');
						exit;
					} else if ($f->getProfile() == 2) {
						$_SESSION['usuario'] += array('Perfil' => 'Cobrador');
						$_SESSION['perfiles']  = 'billing';
						header('Location: ./?dir=billing&controller=StudentBilling&action=Index');
						exit;
					}
					}
				}
			}

			$allTeachers = $teacherMethods->FindAll();
			if (isset($allTeachers)) {
				foreach ($allTeachers as $p) {
					if ($p->getEmail() == $email && password_verify($password, $p->getPassword()) && $p->getStatus() == 1) {
						$_SESSION['usuario'] = array(
							'Nombre' => $p->getName(),
							'Id' => $p->getId(),
							'PrimerApellido' => $p->getFirstLastName(),
							'SegundoApellido' => $p->getSecondLastName(),
							'Correo' => $p->getEmail(),
							'Foto' => $p->getProfilePhoto()
						);
						$_SESSION['usuario'] += array('Perfil' => 'Profesor', 'Comidas' => $p->getMeals(), 'Cedula' => $p->getIdCard());
					$_SESSION['perfiles']  = 'client';
					$teacherId = $_SESSION['usuario']['Id'];
					header('Location: ./?dir=client&controller=ClientHome&action=Index&id=' . $teacherId . '&perfil=Profesor');
					exit;
				}
			}
		}

		$allStudents = $studentMethods->FindAll();
		if (isset($allStudents)) {
			foreach ($allStudents as $e) {
				if ($e->getEmail() == $email && password_verify($password, $e->getPassword()) && $e->getStatus() == 1) {
						$section = new Section();
						$specialty = new Specialty();
						$specialtyMethods = new SpecialtyMethods();
						$sectionMethods = new SectionMethods();

						$section = $sectionMethods->Find($e->getSectionId());
						$specialty = $specialtyMethods->Find($e->getSpecialtyId());
						$_SESSION['usuario'] = array(
							'Nombre' => $e->getName(),
							'Id' => $e->getId(),
							'PrimerApellido' => $e->getFirstLastName(),
							'SegundoApellido' => $e->getSecondLastName(),
							'Correo' => $e->getEmail()
						);
						$_SESSION['usuario'] += array(
							'Perfil' => 'Estudiante',
							'Becado' => $e->getScholarship(),
							'Comidas' => $e->getMeals(),
							'Cedula' => $e->getIdCard(),
							'Foto' => $e->getProfilePhoto(),
							'Especialidad' => $specialty->getDescription(),
							'Seccion' => $section->getDescription()
						);
					$_SESSION['perfiles']  = 'client';
					$studentId = $_SESSION['usuario']['Id'];
					header('Location: ./?dir=client&controller=ClientHome&action=Index&id=' . $studentId . '&perfil=Estudiante');
					exit;
				}
			}
		}
		header('Location: ./?alerta=error');
		} else
			header('Location: ./?alerta=error');
	}
}