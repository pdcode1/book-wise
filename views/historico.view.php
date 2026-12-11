<section class="space-y-6 py-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-lime-400">Administração</p>
        <h1 class="mt-2 text-3xl font-bold">Histórico de auditoria</h1>
        <p class="mt-2 text-stone-400">Eventos recentes de inclusão de livros, lidos do MongoDB.</p>
    </div>

    <?php if ($erro !== null): ?>
        <p role="alert" class="rounded border border-red-700 bg-red-950 p-3 text-red-200"><?= e($erro) ?></p>
    <?php elseif ($eventos === []): ?>
        <p class="rounded-xl border border-dashed border-stone-700 bg-stone-900 p-8 text-stone-400">Ainda não há eventos publicados.</p>
    <?php else: ?>
        <div class="overflow-x-auto rounded-xl border border-stone-800">
            <table class="w-full text-left text-sm">
                <thead class="bg-stone-900 text-stone-300">
                    <tr><th class="p-3">Data</th><th class="p-3">Ação</th><th class="p-3">Livro</th><th class="p-3">Usuário</th><th class="p-3">ID do evento</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($eventos as $evento): ?>
                        <tr class="border-t border-stone-800 align-top">
                            <td class="whitespace-nowrap p-3"><?= e($evento['criado_em']) ?></td>
                            <td class="p-3"><?= e($evento['acao'] ?? '—') ?></td>
                            <td class="p-3"><?= e($evento['livro_titulo'] ?? '—') ?></td>
                            <td class="p-3"><?= e($evento['ator_email'] ?? '—') ?></td>
                            <td class="break-all p-3 font-mono text-xs text-stone-400"><?= e($evento['evento_id']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
