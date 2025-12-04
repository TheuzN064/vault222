<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'db.php';
requireLogin($pdo);

$currentPage = 'senhas';
$editingLogin = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Criar nova credencial
    if ($action === 'add_login') {
        $idCategoria = $_POST['id_categoria'] ?? null;
        $idBanco = $_POST['id_banco'] ?? null;
        if ($idBanco === '') $idBanco = null;

        $stmt = $pdo->prepare('
            INSERT INTO logins (id_usuario, id_categoria, id_banco, site_nome, site_url, login, senha, ativo)
            VALUES (:user, :categoria, :banco, :site_nome, :site_url, :login, :senha, 1)
        ');
        $stmt->execute([
            'user'      => $userId,
            'categoria' => $idCategoria,
            'banco'     => $idBanco,
            'site_nome' => $_POST['site_nome'] ?? '',
            'site_url'  => $_POST['site_url'] ?? '',
            'login'     => $_POST['login'] ?? '',
            'senha'     => $_POST['senha'] ?? '',
        ]);

        header('Location: senhas.php');
        exit;
    }

    // Atualizar credencial
    if ($action === 'update_login' && isset($_POST['id'])) {
        $idCategoria = $_POST['id_categoria'] ?? null;
        $idBanco = $_POST['id_banco'] ?? null;
        if ($idBanco === '') $idBanco = null;

        $stmt = $pdo->prepare('
            UPDATE logins
               SET site_nome    = :site_nome,
                   site_url     = :site_url,
                   login        = :login,
                   senha        = :senha,
                   id_categoria = :categoria,
                   id_banco     = :banco
             WHERE id = :id AND id_usuario = :user
        ');
        $stmt->execute([
            'id'        => $_POST['id'],
            'user'      => $userId,
            'categoria' => $idCategoria,
            'banco'     => $idBanco,
            'site_nome' => $_POST['site_nome'] ?? '',
            'site_url'  => $_POST['site_url'] ?? '',
            'login'     => $_POST['login'] ?? '',
            'senha'     => $_POST['senha'] ?? '',
        ]);

        header('Location: senhas.php');
        exit;
    }

    if ($action === 'delete_login' && isset($_POST['id'])) {
        $stmt = $pdo->prepare('UPDATE logins SET ativo = 0 WHERE id = :id AND id_usuario = :user');
        $stmt->execute([
            'id'   => $_POST['id'],
            'user' => $userId,
        ]);
        header('Location: senhas.php');
        exit;
    }

    // Reativar credencial
    if ($action === 'restore_login' && isset($_POST['id'])) {
        $stmt = $pdo->prepare('UPDATE logins SET ativo = 1 WHERE id = :id AND id_usuario = :user');
        $stmt->execute([
            'id'   => $_POST['id'],
            'user' => $userId,
        ]);
        header('Location: senhas.php');
        exit;
    }
}

// Carrega categorias
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();

// Carrega bancos ativos
$bancos = $pdo->query("SELECT * FROM bancos WHERE ativo = 1 ORDER BY nome")->fetchAll();

// Carregar logins ativos
$sql = "
    SELECT l.*,
           c.nome AS categoria_nome,
           c.cor_hex AS categoria_cor,
           b.nome AS banco_nome
      FROM logins l
INNER JOIN categorias c ON l.id_categoria = c.id
 LEFT JOIN bancos b ON l.id_banco = b.id
     WHERE l.id_usuario = :user AND l.ativo = 1
  ORDER BY c.nome, l.site_nome
";
$stmt = $pdo->prepare($sql);
$stmt->execute(['user' => $userId]);
$logins = $stmt->fetchAll();

// Carregar logins inativos
$sql2 = "
    SELECT l.*,
           c.nome AS categoria_nome,
           c.cor_hex AS categoria_cor,
           b.nome AS banco_nome
      FROM logins l
INNER JOIN categorias c ON l.id_categoria = c.id
 LEFT JOIN bancos b ON l.id_banco = b.id
     WHERE l.id_usuario = :user AND l.ativo = 0
  ORDER BY c.nome, l.site_nome
";
$stmt2 = $pdo->prepare($sql2);
$stmt2->execute(['user' => $userId]);
$loginsInativos = $stmt2->fetchAll();

// Editando login
if (isset($_GET['edit'])) {
    $stmtEd = $pdo->prepare("SELECT * FROM logins WHERE id = :id AND id_usuario = :user AND ativo = 1");
    $stmtEd->execute([
        'id' => $_GET['edit'],
        'user' => $userId
    ]);
    $editingLogin = $stmtEd->fetch();
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vault | Senhas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="layout">
<?php include 'navbar.php'; ?>

<main class="main">

<div class="header">
    <h2>Senhas</h2>
</div>

<section class="card">
    <div class="header">
        <h3><?= $editingLogin ? "Editar credencial" : "Nova credencial" ?></h3>
        <?php if ($editingLogin): ?>
            <a class="button secondary" href="senhas.php">Cancelar edição</a>
        <?php endif; ?>
    </div>

    <form method="POST" class="form-grid">
        <input type="hidden" name="action" value="<?= $editingLogin ? 'update_login' : 'add_login' ?>">
        <?php if ($editingLogin): ?>
            <input type="hidden" name="id" value="<?= $editingLogin['id'] ?>">
        <?php endif; ?>

        <div>
            <label>Site / Serviço</label>
            <input class="input" name="site_nome" required value="<?= htmlspecialchars($editingLogin['site_nome'] ?? '') ?>">
        </div>

        <div>
            <label>URL</label>
            <input class="input" name="site_url" value="<?= htmlspecialchars($editingLogin['site_url'] ?? '') ?>">
        </div>

        <div>
            <label>Login</label>
            <input class="input" name="login" required value="<?= htmlspecialchars($editingLogin['login'] ?? '') ?>">
        </div>

        <div>
            <label>Senha</label>
            <input class="input" name="senha" required value="<?= htmlspecialchars($editingLogin['senha'] ?? '') ?>">
        </div>

        <div>
            <label>Categoria</label>
            <select class="input" name="id_categoria" id="categoriaSelect" required>
                <option value="">Selecione...</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= $cat['id'] ?>"
                        <?= isset($editingLogin['id_categoria']) && $editingLogin['id_categoria'] == $cat['id'] ? "selected" : "" ?>>
                        <?= htmlspecialchars($cat['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- CAMPO BANCO - aparece dinamicamente -->
        <div id="banco-wrapper">
            <label>Banco (opcional)</label>
            <select class="input" name="id_banco">
                <option value="">Sem vínculo</option>
                <?php foreach ($bancos as $banco): ?>
                    <option value="<?= $banco['id'] ?>"
                        <?= isset($editingLogin['id_banco']) && $editingLogin['id_banco'] == $banco['id'] ? "selected" : "" ?>>
                        <?= htmlspecialchars($banco['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="align-self:end;">
            <button type="submit"><?= $editingLogin ? "Atualizar" : "Salvar" ?></button>
        </div>
    </form>
</section>


<section class="card">
    <div class="header">
        <h3>Senhas salvas</h3>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Site</th>
                <th>Login</th>
                <th>Senha</th>
                <th>Categoria</th>
                <th>Banco</th>
                <th>Ações</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($logins as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['site_nome']) ?></td>

                <td>
                    <span id="login_<?= $item['id'] ?>"><?= htmlspecialchars($item['login']) ?></span>
                    <button class="button secondary" onclick="copyText('login_<?= $item['id'] ?>')">Copiar</button>
                </td>

                <td>
                    <span id="mask_<?= $item['id'] ?>">••••••••••</span>
                    <span id="real_<?= $item['id'] ?>" style="display:none;">
                        <?= htmlspecialchars($item['senha']) ?>
                    </span>

                    <button class="button secondary" onclick="toggleSenha(<?= $item['id'] ?>)">👁</button>
                    <button class="button secondary" onclick="copyText('real_<?= $item['id'] ?>')">Copiar</button>
                </td>

                <td>
                    <span style="
                        padding:4px 10px;
                        border-radius:8px;
                        background: <?= $item['categoria_cor'] ?>33;
                        color: <?= $item['categoria_cor'] ?>;
                        font-weight:600;">
                        <?= htmlspecialchars($item['categoria_nome']) ?>
                    </span>
                </td>

                <td>
                    <?= $item['banco_nome'] ? htmlspecialchars($item['banco_nome']) : "<span class='muted'>—</span>" ?>
                </td>

                <td>
                    <a class="button secondary" href="senhas.php?edit=<?= $item['id'] ?>">Editar</a>

                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="delete_login">
                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                        <button class="danger">Exluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

</main>
</div>

<script>
// Aparecer campo de banco quando categoria for "banco", "bancos", "conta" ou "contas"
function updateBancoVisibility() {
    const select = document.getElementById('categoriaSelect');
    const wrapper = document.getElementById('banco-wrapper');

    const texto = select.options[select.selectedIndex].textContent.trim().toLowerCase();
    const categoriasBancarias = ["banco", "bancos", "conta", "contas"];

    if (categoriasBancarias.includes(texto)) {
        wrapper.style.display = '';
    } else {
        wrapper.style.display = 'none';
        wrapper.querySelector('select').value = '';
    }
}

function toggleSenha(id) {
    const mask = document.getElementById("mask_" + id);
    const real = document.getElementById("real_" + id);

    if (real.style.display === "none") {
        real.style.display = "";
        mask.style.display = "none";
    } else {
        real.style.display = "none";
        mask.style.display = "";
    }
}

function copyText(id) {
    let txt = document.getElementById(id).innerText;
    navigator.clipboard.writeText(txt);
}

document.addEventListener("DOMContentLoaded", () => {
    const catSelect = document.getElementById("categoriaSelect");
    if (catSelect) catSelect.addEventListener("change", updateBancoVisibility);
    updateBancoVisibility();
});
</script>

</body>
</html>
