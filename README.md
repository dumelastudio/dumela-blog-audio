# Dumela Blog Audio

Adicione uma faixa de narração no início de um post do WordPress. O player oferece forma de onda opcional, controle de posição, saltos de 15 segundos, velocidade de 1× a 2× e atalhos de teclado. Prepare o áudio no seu editor de preferência e use o WordPress para revisar e aprovar a faixa.

## Instalação

Requer WordPress 6.2 ou posterior e PHP 7.4 ou posterior.

1. Abra **Plugins > Add New Plugin > Upload Plugin**, selecione o ZIP e clique em **Install Now**.
2. Clique em **Activate Plugin**.
3. Abra um post e procure o box **Narração Dumela** abaixo do editor. No editor de blocos, abra **Meta Boxes** se o painel estiver recolhido.

Para instalação manual, extraia a pasta `dumela-blog-audio` em `wp-content/plugins` e ative o plugin.

## Adicionar e revisar uma narração

1. Salve o título e o conteúdo do post.
2. Envie um MP3 ou M4A à **Media Library** e informe o ID do anexo. O ID aparece como `post` no endereço de edição do anexo ou como `item` na visualização modal da biblioteca. Você também pode usar uma URL HTTPS de áudio autorizada.
3. Informe a duração em segundos e o idioma falado, como `pt-BR`. Preencha voz e SHA-256 do roteiro se quiser registrar a origem da faixa. Se o manifesto da sua faixa inclui a assinatura sonora em `finalSpokenSha256`, use esse valor. Caso contrário, você pode usar `scriptSha256`. Marque **Trecho demonstrativo** se a faixa cobrir só parte do texto.
4. Para exibir a forma de onda, cole um array JSON com 8 a 384 amplitudes entre 0 e 1. Cada valor representa o pico de um trecho sucessivo do áudio. Sem picos, o player mostra uma barra de progresso.
5. Clique em **Salvar faixa para revisão** e depois em **Ouvir na prévia do artigo**. O link usa a faixa candidata mesmo quando já há uma faixa aprovada.
6. Com permissão de publicação de posts, clique em **Aprovar faixa para o artigo**. O player aparece no post publicado quando a faixa corresponde ao título e ao corpo salvos. Você pode ouvir a aprovada pela prévia, retirá-la do artigo ou descartar uma candidata.

Na prévia padrão, uma faixa aprovada e compatível com o texto tem preferência. A candidata atual aparece quando ainda não há uma aprovada compatível. Alterações no título ou corpo exigem conferir e vincular novamente a faixa para a versão salva. As ações do box operam sobre o áudio. Salve ou publique o post separadamente pelos controles do WordPress.

Depois de iniciar o player, **Space** alterna reprodução e pausa, **←** e **→** movem 15 segundos, e **↑** e **↓** ajustam a velocidade em 0,1×. Editores de texto e campos de formulário preservam seus comandos.

## Mídia externa e privacidade

Use apenas gravações liberadas para acesso pelo endereço do arquivo. O WordPress normalmente permite abrir um arquivo enviado à biblioteca pelo endereço direto, mesmo quando o post ainda está em rascunho. A prévia em si exige login e permissão de editar aquele post e envia cabeçalhos para evitar cache compartilhado.

Você pode informar um arquivo estático de áudio do Mux no formato `https://stream.mux.com/<playback-id>/audio.m4a`. Para aceitar MP3/M4A de outro servidor HTTPS, um administrador pode permitir o domínio exato no filtro abaixo, em um plugin específico do site:

```php
add_filter( 'dumela_blog_audio_delivery_hosts', static function ( array $hosts ): array {
    $hosts[] = 'audio.example.com';
    return $hosts;
} );
```

Links externos aceitam HTTPS sem portas personalizadas, credenciais, parâmetros, fragmentos ou tokens no endereço. Use arquivos que aceitem requisições por intervalo de bytes para permitir navegação em faixas longas.

O plugin armazena os dados da faixa nos metadados do post e usa a sessão existente do WordPress nas prévias. O JavaScript, o CSS e o player são locais. O plugin não inclui telemetria nem faz pedidos a serviços de síntese de voz. Com JavaScript ativo, o navegador solicita o arquivo quando a pessoa inicia a reprodução. Com JavaScript desativado, o controle nativo usa `preload="none"`, uma indicação que o navegador pode interpretar conforme sua política. Ao usar mídia externa, o servidor que a hospeda pode receber o endereço IP, o agente do navegador, o referenciador conforme a política do site e detalhes da requisição do áudio. Consulte [Privacidade do Mux](https://www.mux.com/privacy) e [Termos do Mux](https://www.mux.com/terms) se usar esse serviço opcional.

## API para integrações

O endpoint `GET /wp-json/dumela-blog-audio/v1/posts/{id}` exige uma sessão ou autenticação REST do WordPress com permissão de editar o post. Envie `post_hash` e `etag` retornados pela leitura no JSON de um `POST` ao mesmo endereço. Escolha `action` entre `stage`, `approve`, `withdraw` e `discard`.

`stage` recebe `track` contendo `attachment_id` ou `url`, mais `duration` em segundos. São opcionais `locale`, `peaks`, `voice`, `sample` e `script_sha256`. Aprovar ou retirar a faixa exige permissão de publicar posts. Releia os valores e confira o texto quando a API retornar `409`.

As gravações da narração usam uma trava por post no diretório temporário configurado no WordPress. Se a instalação distribuir o PHP entre servidores, o diretório de travas precisa ser compartilhado por todos os processos, com suporte a `flock`.

Ao desativar ou excluir o plugin, as faixas e seus metadados continuam no WordPress e podem ser retomados com a reinstalação. Apagar um anexo da **Media Library** retira a disponibilidade do arquivo. Em sites com cache de página, limpe o cache do post ao trocar a faixa caso o sistema de cache não atualize o conteúdo automaticamente.

## Testes da fonte

Na pasta do plugin, rode `php tests/preview.php` para conferir a seleção de faixas, as permissões de prévia e os avisos no editor. Para validar a sintaxe do player, rode `node --check assets/player.js`. A suíte está na exportação de código-fonte.

## Licença

Copyright (c) 2026 Dumela. Distribuído sob a GNU General Public License, versão 2 ou qualquer versão posterior. Consulte [LICENSE](LICENSE).
