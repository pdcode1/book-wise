<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Book Wise</title>

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-stone-950 text-stone-200">

    <header class="bg-stone-900">

        <nav class="mx-auto max-w-screen-lg flex justify-between py-4">

            <a href="/" class="font-bold text-xl tracking-wide">Book Wise</a>

            <ul class="flex space-x-4 font-bold">

                <li><a href="/" class="text-lime-500">Explorar</a></li>
                <li><a href="/meus-livros" class="hover:underline">Meus livros</a></li>
                <?php if (($_SESSION['usuario']['papel'] ?? '') === 'superadmin'): ?>
                    <li><a href="/historico" class="hover:underline">Histórico</a></li>
                <?php endif; ?>

            </ul>

            <ul class="flex space-x-4 items-center">
                <?php if (isset($_SESSION['usuario'])): ?>
                    <li><?= e($_SESSION['usuario']['nome']) ?></li>
                    <li>
                        <form method="post" action="/logout">
                            <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
                            <button class="hover:underline" type="submit">Sair</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="/login" class="hover:underline">Entrar</a></li>
                    <li><a href="/cadastro" class="hover:underline">Criar conta</a></li>
                <?php endif; ?>
            </ul>

        </nav>

    </header>

    <main class="mx-auto max-w-screen-lg space-y-6">
        <?php require "views/{$view}.view.php" ?>
    </main>

</body>

</html>
