<?php
// navbar reutilizável
$currentPage = $currentPage ?? '';
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h1>🔐 Vault</h1>
   <div class="sidebar-footer">
        <?php if (!empty($currentUser)): ?>
            <div class="user-box">
                <div class="muted">Logado como</div>
                <strong class="user-name">
                    <?= htmlspecialchars($currentUser['nome']) ?>
                </strong>
                
            </div>
        <?php endif; ?>
        <br>
        <nav class="nav">
            <a class="<?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="index.php">Dashboard</a>
            <a class="<?= $currentPage === 'bancos' ? 'active' : '' ?>" href="bancos.php">Bancos</a>
            <a class="<?= $currentPage === 'cartoes' ? 'active' : '' ?>" href="cartoes.php">Cartões</a>
            <a class="<?= $currentPage === 'senhas' ? 'active' : '' ?>" href="senhas.php">Senhas</a>
        </nav>
    </div>

 
        

        <div class="relationships">
            <p>Relacionamentos</p>
            <small>
                logins.id_usuario → usuarios.id<br>
                logins.id_categoria → categorias.id<br>
                cartoes.id_usuario → usuarios.id<br>
                cartoes.id_banco → bancos.id (ON DELETE RESTRICT)<br>
                logs.id_usuario → usuarios.id
            </small>
        </div>
    </div>
    <a class="button secondary logout-btn" href="login.php?logout=1">Sair</a>
</aside>
