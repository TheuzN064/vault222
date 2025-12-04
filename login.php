<?php
require_once 'db.php';

// Encerrar sessão
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$errors = [];
$mode = $_GET['mode'] ?? 'register';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'login';
    $mode = $formType === 'register' ? 'register' : 'login';

    // Lógica de Login
    if ($formType === 'login') {
        $email = trim($_POST['email'] ?? '');
        $senha = trim($_POST['senha'] ?? '');

        if ($email === '' || $senha === '') {
            $errors[] = 'Informe e-mail e senha.';
        } else {
            $stmt = $pdo->prepare('SELECT id, nome, email FROM usuarios WHERE email = :email AND senha = :senha');
            $stmt->execute(['email' => $email, 'senha' => $senha]);
            $user = $stmt->fetch();

            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Credenciais inválidas.';
            }
        }
    }

    // Lógica de Registro
    if ($formType === 'register') {
        $nome  = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = trim($_POST['senha'] ?? '');

        if ($nome === '' || $email === '' || $senha === '') {
            $errors[] = 'Preencha todos os campos.';
        } else {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE email = :email');
            $exists->execute(['email' => $email]);

            if ($exists->fetchColumn() > 0) {
                $errors[] = 'E-mail já cadastrado.';
            } else {
                $insert = $pdo->prepare('INSERT INTO usuarios (nome, email, senha) VALUES (:nome, :email, :senha)');
                $insert->execute(['nome' => $nome, 'email' => $email, 'senha' => $senha]);
                $newUserId = (int) $pdo->lastInsertId();
                $_SESSION['user_id'] = $newUserId;
                header('Location: index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Docsave | Autenticação</title>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap');

        :root {
            --blue: #0022ffb3; /* Azul elétrico da imagem */
            --dark: #0f1118;
            --panel-white: #262b3b;
            --input-bg: #8d97baff; 
            --text-dark: #111827;
            --text-gray: #e2e2e2ff;
            --radius: 20px;
            font-family: 'Poppins', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--dark);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            /* Fundo levemente claro para contraste */
            background: #161a23; 
        }

        /* CARD PRINCIPAL */
        .auth-split-card {
            width: 100%;
            max-width: 900px;
            min-height: 550px;
            display: flex;
            background: var(--panel-white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }

        /* PAINEL ESQUERDO (AZUL) */
        .auth-panel-left {
            width: 40%;
            background: var(--blue);
            color: #fff;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            text-align: left;
        }

        .auth-logo {
            position: absolute;
            top: 30px;
            left: 30px;
            font-size: 20px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .auth-left-title {
            font-size: 32px;
            line-height: 1.2;
            font-weight: 800;
            margin-bottom: 20px;
            text-transform: capitalize;
        }

        .auth-left-text {
            font-size: 14px;
            font-weight: 500;
            line-height: 1.5;
            opacity: 0.9;
            margin-bottom: 40px;
            max-width: 85%;
        }

        .auth-left-button {
            display: inline-block;
            width: 100%;
            max-width: 180px;
            background: transparent;
            border: 2px solid #ffffff;
            padding: 12px 0;
            text-align: center;
            border-radius: 12px;
            color: #fff;
            font-weight: 800;
            font-size: 14px;
            text-transform: uppercase;
            text-decoration: none;
            transition: 0.3s;
        }

        .auth-left-button:hover {
            background: #ffffff;
            color: var(--blue);
        }

        /* PAINEL DIREITO (BRANCO) */
        .auth-panel-right {
            flex: 1;
            padding: 40px 60px;
            background: var(--panel-white);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }

        .auth-right-title {
            color: var(--blue);
            font-size: 28px;
            font-weight: 900;
            margin-bottom: 10px;
        }

        .auth-right-subtitle {
            color: var(--text-gray);
            font-weight: 700;
            font-size: 15px;
            margin-bottom: 30px;
        }

        .auth-form {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        /* INPUTS */
        .auth-input-group {
            background: var(--input-bg);
            height: 55px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            padding: 0 20px;
        }

        .auth-icon {
            font-size: 18px;
            margin-right: 15px;
            color: #666;
            opacity: 0.7;
        }

        .auth-input {
            border: none;
            background: transparent;
            outline: none;
            font-size: 13px;
            font-weight: 700;
            width: 100%;
            color: var(--text-dark);
            font-family: 'Poppins', sans-serif;
        }
        
        .auth-input::placeholder {
            color: #ffffffff;
            text-transform: uppercase;
        }

        /* BOTÃO PRETO */
        .auth-submit {
            margin-top: 15px;
            height: 50px;
            background: #000000;
            color: #ffffff;
            border-radius: 25px;
            font-weight: 800;
            font-size: 14px;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            border: none;
            width: 180px;
            align-self: center;
            transition: 0.3s;
        }

        .auth-submit:hover {
            transform: scale(1.05);
            background: #222;
        }

        .alert {
            background: #fee2e2;
            color: #b91c1c;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 15px;
            width: 100%;
        }

        /* MOBILE */
        @media (max-width: 768px) {
            .auth-split-card { flex-direction: column; min-height: auto; }
            .auth-panel-left, .auth-panel-right { width: 100%; padding: 30px; }
            .auth-logo { position: relative; top: 0; left: 0; margin-bottom: 20px; justify-content: center;}
            .auth-panel-left { align-items: center; text-align: center; }
            .auth-left-text { max-width: 100%; }
        }
    </style>
</head>
<body>

    <div class="auth-split-card">

        <?php if ($mode === 'register'): ?>
            <div class="auth-panel-left">
                <div class="auth-logo">
                    <span>🔐</span> Vault
                </div>
                <h1 class="auth-left-title">Bem-Vindo de<br>volta</h1>
                <p class="auth-left-text">
                    Acesse sua conta agora<br>mesmo
                </p>
                <a href="?mode=login" class="auth-left-button">ENTRAR</a>
            </div>

            <div class="auth-panel-right">
                <h2 class="auth-right-title">Crie sua conta</h2>
                <p class="auth-right-subtitle">Cadastre seus dados</p>

                <?php if ($errors): ?>
                    <div class="alert">
                        <?php foreach ($errors as $e): ?>
                            <div><?= htmlspecialchars($e) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form">
                    <input type="hidden" name="form_type" value="register">

                    <div class="auth-input-group">
                        <span class="auth-icon">👤</span>
                        <input class="auth-input" name="nome" placeholder="NOME" required value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
                    </div>

                    <div class="auth-input-group">
                        <span class="auth-icon">✉️</span>
                        <input class="auth-input" type="email" name="email" placeholder="EMAIL" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="auth-input-group">
                        <span class="auth-icon">🔒</span>
                        <input class="auth-input" type="password" name="senha" placeholder="SENHA" required>
                    </div>

                    <button type="submit" class="auth-submit">CADASTRAR</button>
                </form>
            </div>

        <?php else: ?>
            <div class="auth-panel-left">
                <div class="auth-logo">
                    <span>🔐</span> Vault
                </div>
                <h1 class="auth-left-title">Olá,<br>Visitante</h1>
                <p class="auth-left-text">Cadastre seus dados e<br>junte-se a nós</p>
                <a href="?mode=register" class="auth-left-button">CADASTRAR</a>
            </div>

            <div class="auth-panel-right">
                <h2 class="auth-right-title">Bem-Vindo</h2>
                <p class="auth-right-subtitle">Faça login para continuar</p>

                <?php if ($errors): ?>
                    <div class="alert">
                        <?php foreach ($errors as $e): ?>
                            <div><?= htmlspecialchars($e) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="auth-form">
                    <input type="hidden" name="form_type" value="login">

                    <div class="auth-input-group">
                        <span class="auth-icon">✉️</span>
                        <input class="auth-input" type="email" name="email" placeholder="EMAIL" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="auth-input-group">
                        <span class="auth-icon">🔒</span>
                        <input class="auth-input" type="password" name="senha" placeholder="SENHA" required>
                    </div>

                    <button type="submit" class="auth-submit">ENTRAR</button>
                </form>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>