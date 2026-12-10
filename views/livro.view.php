<?= $livro['titulo']; ?>

<div class="p-2 rounded border-stone-800 border-2 bg-stone-900">

    <div class="flex">

        <img src="<?= htmlspecialchars($livro['imagem'], ENT_QUOTES, 'UTF-8') ?>"
            alt="Capa de <?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>"
            class="w-1/3 h-40 object-contain" loading="lazy">

        <div class="space-y-1">

            <a href="/livro?id=<?= $livro['id'] ?>" class="font-semibold hover:underline"><?= $livro['titulo'] ?></a>
            <div class="text-xs italic"><?= $livro['autor'] ?></div>
            <div class="text-xs italic">⭐⭐⭐⭐⭐(3 Avaliações)</div>

        </div>

    </div>

    <div class="text-sm mt-2"><?= $livro['descricao'] ?></div>

</div>
