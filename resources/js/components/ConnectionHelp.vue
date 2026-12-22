<template>
    <div class="stack connection-help">
        <p>
            O git.local usa a conta ativa do GitHub CLI neste computador. Abra o
            terminal com o mesmo usuário que executa o PHP.
        </p>
        <p>
            <b>1. Conecte sua conta</b> com o
            <a
                class="link"
                href="https://cli.github.com/"
                target="_blank"
                rel="noopener noreferrer"
                >GitHub CLI</a
            >. Autorize o acesso no navegador e confira o login ativo.
        </p>
        <pre>
gh auth login -h github.com --web
gh auth status -h github.com --active</pre>
        <p>
            <b>2. Confira as organizações.</b> Se uma delas usa SSO, entre nela
            pelo navegador e autorize o GitHub CLI. Para consultar Packages,
            confira se há acesso de leitura.
        </p>
        <pre>gh auth refresh -h github.com -s read:org,read:packages</pre>
        <p>
            <b>3. Recarregue o painel.</b> Para usar outro login já conectado,
            troque de conta e recarregue a página.
        </p>
        <pre>gh auth switch -h github.com</pre>
        <p class="info">
            O filtro de organizações só muda o que você vê. As ações usam o
            login ativo. Nunca cole tokens neste painel.
        </p>
    </div>
</template>
