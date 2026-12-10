<form method="get" action="/" class="w-full flex space-x-2 mt-6">

    <input type="search" name="q" maxlength="120" value="<?= htmlspecialchars($termo, ENT_QUOTES, 'UTF-8') ?>"
        class="border-stone-800 border-2 rounded-md bg-stone-900 text-sm focus:outline-none px-2 py-1 w-full"
        placeholder="Pesquisar por título...">

    <button type="submit" aria-label="Pesquisar">🔎</button>

</form>

<section class="grid gap-4 grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
    <?php if (empty($livros)): ?>
        <div class="p-2 rounded border-stone-800 border-2 bg-stone-900">
            <?= $termo === '' ? 'Nenhum livro cadastrado.' : 'Nenhum livro encontrado para essa pesquisa.' ?>
        </div>
    <?php endif; ?>
    <?php foreach ($livros as $livro): ?>

        <div class="p-2 rounded border-stone-800 border-2 bg-stone-900">

            <div class="flex">

                <img src="<?= htmlspecialchars($livro['imagem'], ENT_QUOTES, 'UTF-8') ?>"
                    alt="Capa de <?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                    class="w-1/3 h-40 object-contain" loading="lazy">

                <div class="space-y-1">

                    <a href="/livro?id=<?= $livro['id'] ?>"
                        class="font-semibold hover:underline"><?= $livro['titulo'] ?></a>
                    <div class="text-xs italic"><?= $livro['autor'] ?></div>
                    <div class="text-xs italic">⭐⭐⭐⭐⭐(3 Avaliações)</div>

                </div>

            </div>

            <div class="text-sm mt-2"><?= $livro['descricao'] ?></div>

        </div>

    <?php endforeach; ?>

</section>
