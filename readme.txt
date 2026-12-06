=== Dumela Blog Audio ===
Tags: audio, narration, audio player, accessibility
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Adicione narração aos artigos, com player de áudio e revisão no editor do WordPress.

== Description ==

O Dumela Blog Audio coloca uma faixa aprovada no início do post quando ela corresponde ao texto salvo. Use sua gravação MP3 ou M4A e confira a candidata na prévia autenticada antes de aprovar.

* Player com barra de progresso, forma de onda opcional, saltos de 15 segundos e ajuste de velocidade de 1× a 2×.
* Revisão de narração no editor clássico e no editor de blocos.
* Reprodução dos arquivos da Biblioteca de Mídia e das URLs de áudio HTTPS configuradas pelo site.
* Controle de versão por título e corpo do post.

== Installation ==

1. Abra Plugins > Add New Plugin > Upload Plugin e instale o ZIP.
2. Ative Dumela Blog Audio.
3. Salve um post e abra o box Narração Dumela. Informe o ID de um anexo MP3/M4A ou uma URL autorizada de áudio, mais a duração.
4. Salve a faixa para revisão, escute na prévia e aprove com uma conta que possa publicar posts.

== Frequently Asked Questions ==

= Preciso de um serviço externo de áudio? =

A Biblioteca de Mídia do WordPress basta. URLs estáticas de áudio do Mux são opcionais. Administradores podem autorizar outros hosts HTTPS pelo filtro dumela_blog_audio_delivery_hosts. Consulte README.md para os formatos aceitos, a API e exemplos de configuração.

= O áudio da prévia fica privado? =

A página de prévia exige login e permissão de edição do post. A mídia pode estar acessível pelo endereço direto. Use arquivos liberados para acesso público.

== External services ==

O plugin não inclui telemetria. Ao selecionar um endereço de áudio do Mux ou de outro servidor externo, o navegador do visitante acessa esse host para tocar o arquivo. O provedor pode receber dados da conexão, como IP, agente do navegador e referenciador. Para o Mux, consulte https://www.mux.com/privacy e https://www.mux.com/terms. Com mídia local, nenhum serviço externo é necessário.

== Changelog ==

= 1.0.0 =

* Primeira edição pública do plugin de narração.
