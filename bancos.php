<?php
require_once 'db.php';
requireLogin($pdo);

$currentPage = 'bancos';
$editingBanco = null;
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Criar novo banco
    if ($action === 'add_banco') {
        $stmt = $pdo->prepare('INSERT INTO bancos (nome, codigo_banco) VALUES (:nome, :codigo)');
        $stmt->execute([
            'nome'   => $_POST['nome'] ?? '',
            'codigo' => $_POST['codigo_banco'] ?? '',
        ]);
        header('Location: bancos.php');
        exit;
    }

    // Atualizar banco existente
    if ($action === 'update_banco' && isset($_POST['id'])) {
        $stmt = $pdo->prepare('UPDATE bancos SET nome = :nome, codigo_banco = :codigo WHERE id = :id');
        $stmt->execute([
            'id'     => $_POST['id'],
            'nome'   => $_POST['nome'] ?? '',
            'codigo' => $_POST['codigo_banco'] ?? '',
        ]);
        header('Location: bancos.php');
        exit;
    }

    // Excluir (soft delete) banco
    if ($action === 'delete_banco' && isset($_POST['id'])) {
        $idBanco = (int) $_POST['id'];

        // Pega nome do banco para mensagem
        $stmtNome = $pdo->prepare('SELECT nome FROM bancos WHERE id = :id');
        $stmtNome->execute(['id' => $idBanco]);
        $nomeBanco = $stmtNome->fetchColumn() ?: 'este banco';

        // Verifica cartões ativos vinculados
        $hasCards = $pdo->prepare('SELECT COUNT(*) FROM cartoes WHERE id_banco = :id AND ativo = 1');
        $hasCards->execute(['id' => $idBanco]);
        $qtdCards = (int) $hasCards->fetchColumn();

        // Verifica senhas (logins) ativas vinculadas
        $hasLogins = $pdo->prepare('SELECT COUNT(*) FROM logins WHERE id_banco = :id AND ativo = 1');
        $hasLogins->execute(['id' => $idBanco]);
        $qtdLogins = (int) $hasLogins->fetchColumn();

        if ($qtdCards > 0 || $qtdLogins > 0) {
            // Não deixa excluir se tiver vínculos – monta mensagem detalhada
            $partes = [];
            if ($qtdCards > 0) {
                $partes[] = $qtdCards . ' cartão(ões) ativo(s)';
            }
            if ($qtdLogins > 0) {
                $partes[] = $qtdLogins . ' senha(s) vinculada(s)';
            }
            $detalhe = implode(' e ', $partes);

            $errorMessage = 'Não é possível excluir o banco "' . htmlspecialchars($nomeBanco) .
                '" porque ainda existem ' . $detalhe . ' usando este banco. ' .
                'Remova ou altere esses registros antes de excluir o banco.';
        } else {
            $stmt = $pdo->prepare('UPDATE bancos SET ativo = 0 WHERE id = :id');
            $stmt->execute(['id' => $idBanco]);
            header('Location: bancos.php');
            exit;
        }
    }
}

// Lista somente bancos ativos
$bancos = $pdo->query('SELECT * FROM bancos WHERE ativo = 1 ORDER BY nome')->fetchAll();

// Banco em edição
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM bancos WHERE id = :id AND ativo = 1');
    $stmt->execute(['id' => $_GET['edit']]);
    $editingBanco = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vault | Bancos</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="layout">
    <?php include 'navbar.php'; ?>
    <main class="main">
        <div class="header">
            <h2>Bancos</h2>
            <a class="button secondary" href="cartoes.php">Ver Cartões</a>
        </div>

        <?php if ($errorMessage): ?>
            <div class="alert" style="margin-bottom:16px;">
                <?= $errorMessage ?>
            </div>
        <?php endif; ?>

        <section class="card">
            <div class="header">
                <h3><?= $editingBanco ? 'Editar banco' : 'Adicionar banco' ?></h3>
                <?php if ($editingBanco): ?>
                    <a class="button secondary" href="bancos.php">Cancelar edição</a>
                <?php endif; ?>
            </div>

            <form method="POST" class="form-grid">
                <input type="hidden" name="action" value="<?= $editingBanco ? 'update_banco' : 'add_banco' ?>">
                <?php if ($editingBanco): ?>
                    <input type="hidden" name="id" value="<?= $editingBanco['id'] ?>">
                <?php endif; ?>

                <div>
                    <label>Nome do banco</label>
                    <input
                        class="input"
                        name="nome"
                        required
                        value="<?= htmlspecialchars($editingBanco['nome'] ?? '') ?>"
                    >
                </div>

                <div>
                    <label>Tipo de conta</label>
                    <select class="input" name="codigo_banco" required>
                        <option value="">Selecione...</option>
                        <?php
                        $tiposConta = [
                            'Conta corrente',
                            'Poupança',
                            'Conta salário',
                            'Conta pagamento',
                            'Outro',
                        ];
                        $valorAtualTipo = $editingBanco['codigo_banco'] ?? '';
                        foreach ($tiposConta as $tipo) {
                            $selected = ($valorAtualTipo === $tipo) ? 'selected' : '';
                            echo '<option value="' . htmlspecialchars($tipo) . '" ' . $selected . '>'
                               . htmlspecialchars($tipo)
                               . '</option>';
                        }
                        ?>
                    </select>
                </div>

                <div style="align-self:end;">
                    <button type="submit">
                        <?= $editingBanco ? 'Atualizar' : 'Salvar' ?>
                    </button>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="header">
                <h3>Lista de bancos</h3>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Tipo de conta</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($bancos as $banco): ?>
                    <tr>
                        <td><?= htmlspecialchars($banco['nome']) ?></td>
                        <td><?= htmlspecialchars($banco['codigo_banco']) ?></td>
                        <td>
                            <a class="button secondary" href="bancos.php?edit=<?= $banco['id'] ?>">Editar</a>
                            <form method="POST" style="display:inline"
                                  onsubmit="return confirm('Marcar este banco como excluído? Ele deixará de aparecer nas telas e só poderá ser reativado diretamente no banco de dados.');">
                                <input type="hidden" name="action" value="delete_banco">
                                <input type="hidden" name="id" value="<?= $banco['id'] ?>">
                                <button class="danger" type="submit">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (! $bancos): ?>
                    <tr>
                        <td colspan="3" style="text-align:center;">Nenhum banco ativo cadastrado.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>
</body>
</html>
