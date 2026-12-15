<?php
declare(strict_types=1);
session_start();

// ---------- Configuração do banco ----------
const DB_HOST = 'localhost';
const DB_NAME = 'cadastro_db';
const DB_USER = 'cadastro_user';
const DB_PASS = 'SenhaForte@123'; // mesma senha do banco.sql

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Erro ao conectar ao banco de dados.');
}

// ---------- Helpers ----------
function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function flash(string $tipo, string $msg): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'msg' => $msg];
}

// ---------- Processa ações (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Token de segurança inválido.');
    }

    $acao = $_POST['acao'] ?? '';

    // CREATE e UPDATE compartilham as mesmas validações
    if ($acao === 'cadastrar' || $acao === 'atualizar') {
        $id       = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $nome     = trim($_POST['nome'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');

        if ($acao === 'atualizar' && !$id) {
            flash('erro', 'ID de usuário inválido.');
        } elseif ($nome === '' || mb_strlen($nome) > 100) {
            flash('erro', 'Informe um nome válido (até 100 caracteres).');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            flash('erro', 'Informe um e-mail válido.');
        } elseif ($telefone !== '' && !preg_match('/^[0-9()+\-\s]{8,20}$/', $telefone)) {
            flash('erro', 'Telefone inválido.');
        } else {
            try {
                if ($acao === 'cadastrar') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO usuarios (nome, email, telefone) VALUES (:nome, :email, :tel)'
                    );
                    $stmt->execute([
                        ':nome'  => $nome,
                        ':email' => $email,
                        ':tel'   => $telefone !== '' ? $telefone : null,
                    ]);
                    flash('ok', 'Usuário cadastrado com sucesso!');
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE usuarios SET nome = :nome, email = :email, telefone = :tel WHERE id = :id'
                    );
                    $stmt->execute([
                        ':nome'  => $nome,
                        ':email' => $email,
                        ':tel'   => $telefone !== '' ? $telefone : null,
                        ':id'    => $id,
                    ]);
                    flash('ok', 'Usuário atualizado com sucesso!');
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    flash('erro', 'Este e-mail já está cadastrado para outro usuário.');
                } else {
                    flash('erro', 'Erro ao salvar os dados do usuário.');
                }
            }
        }
    }

    // DELETE
    if ($acao === 'remover') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
            $stmt->execute([':id' => $id]);
            flash('ok', 'Usuário removido.');
        }
    }

    // Post/Redirect/Get: limpa parâmetros da URL e evita reenvio do formulário
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// ---------- Dados para exibição (READ) ----------
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Verifica se foi solicitado edição via GET (?editar=ID)
$editando = null;
if (isset($_GET['editar'])) {
    $idEditar = filter_var($_GET['editar'], FILTER_VALIDATE_INT);
    if ($idEditar) {
        $stmt = $pdo->prepare('SELECT id, nome, email, telefone FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => $idEditar]);
        $editando = $stmt->fetch() ?: null;
    }
}

$usuarios = $pdo->query(
    'SELECT id, nome, email, telefone, criado_em FROM usuarios ORDER BY id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CRUD de Usuários</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 24px 12px;
            color: #1f2937;
        }
        .container { max-width: 860px; margin: 0 auto; }
        .card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,.08);
        }
        h1 { margin-top: 0; font-size: 1.5rem; }
        h2 { margin-top: 0; font-size: 1.2rem; }
        label { display: block; margin-top: 12px; font-weight: 600; font-size: .9rem; }
        input[type=text], input[type=email], input[type=tel] {
            width: 100%;
            padding: 10px;
            margin-top: 4px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 1rem;
        }
        .btn {
            display: inline-block;
            border: 0;
            border-radius: 6px;
            padding: 10px 18px;
            font-size: .95rem;
            cursor: pointer;
            color: #fff;
            text-decoration: none;
            line-height: 1.2;
        }
        .btn-primary { background: #2563eb; margin-top: 16px; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary { background: #6b7280; margin-top: 16px; margin-left: 6px; }
        .btn-secondary:hover { background: #4b5563; }
        .btn-warning { background: #d97706; padding: 6px 12px; font-size: .85rem; }
        .btn-warning:hover { background: #b45309; }
        .btn-danger { background: #dc2626; padding: 6px 12px; font-size: .85rem; }
        .btn-danger:hover { background: #b91c1c; }
        .alerta { padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .alerta.ok { background: #dcfce7; color: #166534; }
        .alerta.erro { background: #fee2e2; color: #991b1b; }
        .tabela-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: .92rem; }
        th { background: #f9fafb; }
        .acoes { display: flex; gap: 6px; align-items: center; }
        .acoes form { margin: 0; }
        .vazio { color: #6b7280; text-align: center; padding: 20px; }
    </style>
</head>
<body>
<div class="container">

    <?php if ($flash): ?>
        <div class="alerta <?= e($flash['tipo']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="card">
        <h1><?= $editando ? 'Editar Usuário #' . (int)$editando['id'] : 'Cadastro de Usuários' ?></h1>
        <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="acao" value="<?= $editando ? 'atualizar' : 'cadastrar' ?>">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= (int)$editando['id'] ?>">
            <?php endif; ?>

            <label for="nome">Nome</label>
            <input type="text" id="nome" name="nome" maxlength="100" required
                   value="<?= e($editando['nome'] ?? '') ?>">

            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" maxlength="150" required
                   value="<?= e($editando['email'] ?? '') ?>">

            <label for="telefone">Telefone (opcional)</label>
            <input type="tel" id="telefone" name="telefone" maxlength="20"
                   value="<?= e($editando['telefone'] ?? '') ?>">

            <button type="submit" class="btn btn-primary">
                <?= $editando ? 'Salvar Alterações' : 'Cadastrar' ?>
            </button>

            <?php if ($editando): ?>
                <a href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <h2>Usuários cadastrados (<?= count($usuarios) ?>)</h2>
        <div class="tabela-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Telefone</th>
                        <th>Cadastro</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$usuarios): ?>
                    <tr><td colspan="6" class="vazio">Nenhum usuário cadastrado.</td></tr>
                <?php else: foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= (int)$u['id'] ?></td>
                        <td><?= e($u['nome']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['telefone'] ?? '-') ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($u['criado_em']))) ?></td>
                        <td class="acoes">
                            <a href="?editar=<?= (int)$u['id'] ?>" class="btn btn-warning">Editar</a>
                            <form method="post"
                                  onsubmit="return confirm('Remover o usuário <?= e(addslashes($u['nome'])) ?>?');">
                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                                <input type="hidden" name="acao" value="remover">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-danger">Remover</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>