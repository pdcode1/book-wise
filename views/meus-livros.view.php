<section class="space-y-8 py-8">
    <div class="flex flex-col gap-4 rounded-2xl border border-stone-800 bg-gradient-to-br from-stone-900 to-stone-950 p-6 shadow-lg sm:flex-row sm:items-center sm:justify-between sm:p-8">
        <div>
            <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-lime-400">Sua biblioteca</p>
            <h1 class="text-3xl font-bold tracking-tight">Meus livros</h1>
            <p class="mt-2 text-stone-400">Organize e acompanhe sua coleção pessoal.</p>
        </div>
        <?php if ($editarId !== null): ?>
            <a href="/meus-livros" class="inline-flex items-center justify-center rounded-lg border border-stone-700 px-5 py-3 font-semibold transition hover:border-stone-500 hover:bg-stone-800">Cancelar edição</a>
        <?php else: ?>
            <a href="/novo-livro" class="inline-flex items-center justify-center gap-2 rounded-lg bg-lime-500 px-5 py-3 font-bold text-stone-950 shadow transition hover:bg-lime-400 focus:outline-none focus:ring-2 focus:ring-lime-300">
                <span aria-hidden="true" class="text-xl leading-none">+</span> Adicionar livro
            </a>
        <?php endif; ?>
    </div>

    <?php if ($erro !== null): ?>
        <p role="alert" class="rounded border border-red-700 bg-red-950 p-3 text-red-200"><?= e($erro) ?></p>
    <?php endif; ?>

    <?php if ($editarId !== null): ?>
    <form method="post" action="/meus-livros?editar=<?= (int) $editarId ?>"
        class="grid gap-4 rounded-xl border border-stone-800 bg-stone-900 p-5 shadow-md">
        <h2 class="text-lg font-semibold">Editar livro</h2>
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="acao" value="editar">
        <input type="hidden" name="id" value="<?= (int) $editarId ?>">

        <label class="grid gap-1">Título
            <input required maxlength="150" name="titulo" value="<?= e($livro['titulo']) ?>" class="rounded border border-stone-700 bg-stone-950 px-3 py-2">
        </label>
        <label class="grid gap-1">Autor
            <input required maxlength="120" name="autor" value="<?= e($livro['autor']) ?>" class="rounded border border-stone-700 bg-stone-950 px-3 py-2">
        </label>
        <label class="grid gap-1">Descrição
            <textarea required maxlength="2000" name="descricao" rows="3" class="rounded border border-stone-700 bg-stone-950 px-3 py-2"><?= e($livro['descricao']) ?></textarea>
        </label>
        <label class="grid gap-1">URL da capa (opcional)
            <input type="url" maxlength="500" name="imagem" value="<?= e($livro['imagem']) ?>" class="rounded border border-stone-700 bg-stone-950 px-3 py-2">
        </label>
        <button type="submit" class="w-fit rounded-lg bg-lime-500 px-4 py-2 font-semibold text-stone-950 transition hover:bg-lime-400">Salvar alterações</button>
    </form>
    <?php endif; ?>

    <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php if (empty($livros)): ?>
            <div class="rounded-xl border border-dashed border-stone-700 bg-stone-900/70 p-8 sm:col-span-2 lg:col-span-3">
                <p class="text-lg font-semibold">Sua coleção ainda está vazia.</p>
                <p class="mt-1 text-stone-400">Adicione seu primeiro livro para começar.</p>
            </div>
        <?php endif; ?>
        <?php foreach ($livros as $item): ?>
            <article class="group overflow-hidden rounded-xl border border-stone-800 bg-stone-900 shadow-md transition hover:-translate-y-1 hover:border-stone-700 hover:shadow-xl">
                <div class="flex min-h-44 items-center justify-center bg-stone-950/70 p-4">
                <?php if ($item['imagem'] !== ''): ?>
                    <img src="<?= e($item['imagem']) ?>" alt="Capa de <?= e($item['titulo']) ?>" class="h-40 max-w-full object-contain transition group-hover:scale-105" loading="lazy">
                <?php else: ?>
                    <div class="flex h-40 w-28 items-center justify-center rounded-lg border border-stone-800 bg-stone-900 text-4xl text-stone-600" aria-hidden="true">📖</div>
                <?php endif; ?>
                </div>
                <div class="space-y-3 p-5">
                    <div>
                        <h2 class="text-lg font-bold leading-snug"><?= e($item['titulo']) ?></h2>
                        <p class="mt-1 text-sm text-lime-400"><?= e($item['autor']) ?></p>
                    </div>
                    <p class="line-clamp-4 min-h-20 text-sm leading-relaxed text-stone-300"><?= nl2br(e($item['descricao'])) ?></p>
                    <div class="flex items-center justify-between border-t border-stone-800 pt-3">
                        <a class="font-semibold text-lime-400 hover:text-lime-300 hover:underline" href="/meus-livros?editar=<?= (int) $item['id'] ?>">Editar</a>
                        <form method="post" action="/meus-livros" onsubmit="return confirm('Excluir este livro da sua coleção?')">
                            <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button class="rounded-md px-2 py-1 text-sm text-red-400 transition hover:bg-red-950 hover:text-red-300" type="submit">Excluir</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</section>
