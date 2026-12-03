# Gestão de Estoque

## Usar em um computador da loja

1. Extraia o pacote inteiro para uma pasta do usuário com permissão de escrita. No Linux, execute `./GestaoEstoque`. No Windows, dê dois cliques em `GestaoEstoque.exe`.
2. Na primeira abertura, cadastre o nome, o e-mail e a senha do administrador no terminal. O sistema abre no navegador em `http://127.0.0.1:8765`. Mantenha o terminal aberto enquanto usa o programa.
3. Configure o envio de e-mail no arquivo `dados/.env`, criado na primeira abertura. Use `MAIL_MAILER=smtp` e informe `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS` conforme o seu provedor. Use aspas duplas para valores com espaços ou `#`. Feche e reabra o programa após salvar.
4. Entre pelo e-mail do administrador, envie a verificação e abra o link no mesmo computador e navegador. Em **Usuários**, crie as contas de funcionários com nome de usuário e senha. A internet é necessária para o envio do e-mail por um SMTP externo. Após a confirmação, login, estoque e vendas operam localmente.
5. Configure o leitor USB em modo teclado (HID) com sufixo **Enter**. Em **Produtos**, selecione o campo **Código de barras** e leia a etiqueta. Em **Carrinho**, leia no campo de código para adicionar uma unidade. Também é possível digitar o código. O sistema preserva os zeros à esquerda.

A pasta `dados` contém `estoque.sqlite`, as imagens em `storage/app/public` e a configuração em `.env`. Faça uma cópia da pasta com o programa fechado. Para atualizar, extraia a versão nova em uma pasta separada e coloque nela uma cópia da pasta `dados` antes de abrir o programa. O sistema aplica as migrações na abertura.

Para importar um projeto que já usa SQLite, feche o sistema antigo e copie o banco como `dados/estoque.sqlite` e as imagens para `dados/storage/app/public` antes da primeira abertura. Os funcionários existentes recebem nomes de usuário derivados do trecho do e-mail antes de `@` e mantêm suas senhas. O administrador consegue consultar os nomes em **Usuários**. Verificações anteriores de e-mail do administrador são preservadas. Se o banco importado usar um e-mail de demonstração, entre com as credenciais existentes e use **Corrigir e-mail** na tela de verificação para informar um endereço real.

## Gerar os pacotes

Em uma máquina de build, use PHP 8.4 ou superior, Composer e Node.js compatível com o Vite do projeto. Rode `npm ci` se as dependências JS ainda não estiverem instaladas.

- **Linux** Execute `./desktop/build-linux.sh`. O pacote sai em `dist/GestaoEstoque-Linux.tar.gz`. O computador da loja precisa de PHP 8.4+ com PDO SQLite, MBString, OpenSSL e Fileinfo. O pacote já leva as dependências Laravel e os arquivos compilados.
- **Windows x64** Em Windows PowerShell 5.1, execute `powershell -File .\desktop\build-windows.ps1 -PhpZip C:\Downloads\php-8.4-x64-nts.zip` com o ZIP NTS x64 obtido na [página oficial do PHP para Windows](https://windows.php.net/download/). O resultado é `dist/GestaoEstoque-Windows-x64.zip`, com o executável, o PHP e a aplicação. O computador da loja precisa do [Visual C++ Redistributable x64](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist) usado pelo PHP.

## Desenvolvimento

Execute `composer install`, copie `.env.example` para `.env`, gere a chave com `php artisan key:generate` e execute `php artisan migrate`. Após criar o banco, rode `php artisan estoque:admin` para criar o primeiro administrador. O mailer `log` padrão apenas grava mensagens no log Laravel, sem enviar e-mails; a tela de verificação solicita a configuração SMTP também no desenvolvimento. Configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS` no `.env` da raiz conforme seu provedor. Depois, execute `php artisan config:clear` e reinicie o servidor antes de solicitar um novo link. Use `composer dev` para iniciar o projeto e `php artisan test` para rodar os testes.
