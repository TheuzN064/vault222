<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';
requireLogin($pdo);

$currentPage    = 'cartoes';
$editingCartao  = null;
$errorMessage   = '';

// Trata POST (criar / editar / excluir)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Normaliza dados básicos
    $idBanco = isset($_POST['id_banco']) ? (int)$_POST['id_banco'] : null;
    $nome    = trim($_POST['nome_cartao'] ?? '');
    $limite  = isset($_POST['limite']) ? (float)str_replace(',', '.', $_POST['limite']) : 0.0;

    // Criar cartão
    if ($action === 'add_cartao') {
        if (!$idBanco || $nome === '') {
            $errorMessage = 'Preencha todos os campos obrigatórios.';
        } else {
            $stmt = $pdo->prepare('
                INSERT INTO cartoes (id_usuario, id_banco, nome_cartao, limite, ativo)
                VALUES (:user, :banco, :nome, :limite, 1)
            ');
            $stmt->execute([
                'user'   => $userId,
                'banco'  => $idBanco,
                'nome'   => $nome,
                'limite' => $limite,
            ]);


            header('Location: cartoes.php');
            exit;
        }
    }

    // Atualizar cartão
    if ($action === 'update_cartao' && isset($_POST['id'])) {
        $idCartao = (int)$_POST['id'];

        if (!$idBanco || $nome === '') {
            $errorMessage = 'Preencha todos os campos obrigatórios.';
        } else {
            $stmt = $pdo->prepare('
                UPDATE cartoes
                   SET id_banco   = :banco,
                       nome_cartao = :nome,
                       limite      = :limite
                 WHERE id = :id AND id_usuario = :user
            ');
            $stmt->execute([
                'id'     => $idCartao,
                'user'   => $userId,
                'banco'  => $idBanco,
                'nome'   => $nome,
                'limite' => $limite,
            ]);


            header('Location: cartoes.php');
            exit;
        }
    }

    // Soft delete
    if ($action === 'delete_cartao' && isset($_POST['id'])) {
        $idCartao = (int)$_POST['id'];

        $stmt = $pdo->prepare('
            UPDATE cartoes
               SET ativo = 0
             WHERE id = :id AND id_usuario = :user
        ');
        $stmt->execute([
            'id'   => $idCartao,
            'user' => $userId,
        ]);


        header('Location: cartoes.php');
        exit;
    }
}

// Carrega bancos ativos
$bancos = $pdo->query('SELECT * FROM bancos WHERE ativo = 1 ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);

// Lista cartões ativos do usuário
$sql = "
    SELECT
        c.id,
        c.id_banco,
        c.nome_cartao,
        c.limite,
        c.ativo,
        b.nome AS banco_nome
      FROM cartoes c
 LEFT JOIN bancos b ON c.id_banco = b.id
     WHERE c.id_usuario = :user
       AND c.ativo = 1
  ORDER BY c.nome_cartao, c.id
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['user' => $userId]);
$cartoes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Se estiver editando um cartão
if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    $stmt2 = $pdo->prepare('
        SELECT id, id_banco, nome_cartao, limite, ativo
          FROM cartoes
         WHERE id = :id AND id_usuario = :user AND ativo = 1
    ');
    $stmt2->execute([
        'id'   => $idEdit,
        'user' => $userId,
    ]);
    $editingCartao = $stmt2->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vault | Cartões</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="layout">
    <?php include 'navbar.php'; ?>

    <main class="main">

        <div class="header">
            <h2>Cartões</h2>
            <a class="button secondary" href="bancos.php">Gerenciar Bancos</a>
        </div>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert" style="margin-bottom:16px;">
                <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Formulário de cadastro/edição -->
        <section class="card">
            <div class="header">
                <h3><?= $editingCartao ? 'Editar cartão' : 'Adicionar cartão' ?></h3>
                <?php if ($editingCartao): ?>
                    <a class="button secondary" href="cartoes.php">Cancelar</a>
                <?php endif; ?>
            </div>

            <form method="POST" class="form-grid">
                <input type="hidden" name="action"
                       value="<?= $editingCartao ? 'update_cartao' : 'add_cartao' ?>">

                <?php if ($editingCartao): ?>
                    <input type="hidden" name="id" value="<?= (int)$editingCartao['id'] ?>">
                <?php endif; ?>

                <div>
                    <label>Banco</label>
                    <select class="input" required name="id_banco">
                        <option value="">Selecione...</option>
                        <?php foreach ($bancos as $banco): ?>
                            <option value="<?= (int)$banco['id'] ?>"
                                <?= isset($editingCartao['id_banco']) && (int)$editingCartao['id_banco'] === (int)$banco['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($banco['nome'], ENT_QUOTES, 'UTF-8') ?>
                                — <?= htmlspecialchars($banco['codigo_banco'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Nome do cartão</label>
                    <input
                        class="input"
                        name="nome_cartao"
                        required
                        value="<?= htmlspecialchars($editingCartao['nome_cartao'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div>
                    <label>Limite (R$)</label>
                    <input
                        class="input"
                        type="number"
                        step="0.01"
                        name="limite"
                        required
                        value="<?= htmlspecialchars((string)($editingCartao['limite'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div style="align-self:end;">
                    <button type="submit">
                        <?= $editingCartao ? 'Atualizar' : 'Salvar' ?>
                    </button>
                </div>
            </form>
        </section>

        <!-- Lista de cartões -->
        <section class="card">
            <div class="header">
                <h3>Cartões ativos</h3>
                <span class="tag">LEFT JOIN bancos</span>
            </div>

            <table class="table">
                <thead>
                <tr>
                    <th>Cartão</th>
                    <th>Banco</th>
                    <th>Limite</th>
                    <th>Ações</th>
                </tr>
                </thead>

                <tbody>
                <?php foreach ($cartoes as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['nome_cartao'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

                        <td>
                            <?php if (!empty($c['banco_nome'])): ?>
                                <?= htmlspecialchars($c['banco_nome'], ENT_QUOTES, 'UTF-8') ?>
                            <?php else: ?>
                                <span class="muted">Banco removido</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            R$
                            <?= number_format((float)($c['limite'] ?? 0), 2, ',', '.') ?>
                        </td>

                        <td>
                            <a class="button secondary" href="cartoes.php?edit=<?= (int)$c['id'] ?>">Editar</a>

                            <form method="POST" style="display:inline"
                                  onsubmit="return confirm('Excluir este cartão?');">
                                <input type="hidden" name="action" value="delete_cartao">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button class="danger">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!count($cartoes)): ?>
                    <tr>
                        <td colspan="4" style="text-align:center;">
                            Nenhum cartão ativo.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>

    </main>
</div>
</body>
</html>
