<?= e($livro['titulo']); ?>

<div class="p-2 rounded border-stone-800 border-2 bg-stone-900">

    <div class="flex">

        <img src="<?= e($livro['imagem']) ?>"
            alt="Capa de <?= e($livro['titulo']) ?>"
            class="w-1/3 h-40 object-contain" loading="lazy">

        <div class="space-y-1">

            <a href="/livro?id=<?= (int) $livro['id'] ?>" class="font-semibold hover:underline"><?= e($livro['titulo']) ?></a>
            <div class="text-xs italic"><?= e($livro['autor']) ?></div>
            <div class="text-xs italic">⭐⭐⭐⭐⭐(3 Avaliações)</div>

        </div>

    </div>

    <div class="text-sm mt-2"><?= e($livro['descricao']) ?></div>

</div>
