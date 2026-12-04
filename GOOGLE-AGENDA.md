# Integração com o Google Agenda

Com a integração ligada:
- Cada agendamento do site aparece **na hora** no Google Agenda do barbeiro
  (amarelo ⏳ = aguardando confirmação, verde ✂ = confirmado).
- Cancelar, recusar ou marcar falta no painel **apaga** o evento. Reabrir cria de novo.
- Compromissos que o barbeiro marcar direto no Google Agenda (médico, compromisso pessoal)
  **bloqueiam o horário no site** (aparecem em vermelho como "Reservado").

A configuração é feita uma vez só. Leva uns 10 minutos.

---

## 1. Criar o projeto no Google Cloud (gratuito)

1. Entre em https://console.cloud.google.com com a conta Google da barbearia.
2. No topo, clique no seletor de projetos → **Novo projeto** → nome: `barbearia` → **Criar**.
3. Com o projeto selecionado, abra https://console.cloud.google.com/apis/library/calendar-json.googleapis.com
   e clique em **Ativar** (Google Calendar API).

## 2. Criar a conta de serviço (o "robô" que escreve nas agendas)

1. Abra https://console.cloud.google.com/iam-admin/serviceaccounts → **Criar conta de serviço**.
2. Nome: `agenda-barbearia` → **Criar e continuar** → pule as permissões → **Concluir**.
3. Clique na conta criada → aba **Chaves** → **Adicionar chave** → **Criar nova chave** → **JSON** → **Criar**.
   Um arquivo `.json` será baixado.
4. Renomeie esse arquivo para `google.json` e coloque na pasta `credenciais/` do projeto:
   `barbearia/credenciais/google.json`

> ⚠️ Esse arquivo é uma senha. Não mande para ninguém nem publique. A pasta `credenciais/`
> já está bloqueada para o navegador.

Anote o e-mail da conta de serviço (algo como `agenda-barbearia@barbearia-123456.iam.gserviceaccount.com`).
Ele também aparece no painel depois que a integração for ligada.

## 3. Ligar a integração

No `config.php`, troque `'ativo' => false` por `'ativo' => true` na seção **Google Agenda**:

```php
'google_agenda' => [
    'ativo'       => true,
    ...
```

## 4. Compartilhar a agenda de cada barbeiro

Cada barbeiro, no Google Agenda **pelo computador** (https://calendar.google.com):

1. Na lateral esquerda, em **Minhas agendas**, passe o mouse na agenda → **⋮** → **Configurações e compartilhamento**.
2. Em **Compartilhar com pessoas específicas** → **Adicionar pessoas** → cole o e-mail da conta de serviço.
3. Permissão: **Fazer alterações nos eventos** → **Enviar**.
4. Mais abaixo, em **Integrar agenda**, copie o **ID da agenda**
   (na agenda principal, é o próprio Gmail do barbeiro).

> Dica: se o barbeiro não quiser misturar com a agenda pessoal, ele pode criar uma agenda nova
> (ex: "Barbearia") e compartilhar só ela. Mas aí os compromissos pessoais não bloqueiam o site.

## 5. Colocar o ID no painel

1. Painel → **Equipe** → **Editar** no barbeiro.
2. Cole o ID no campo **ID da agenda Google** → **Salvar**.
3. No cartão do barbeiro, clique em **testar**.
   - ✅ "Conectado à agenda…": pronto! Os próximos horários já marcados são enviados para o Google na hora.
   - ⚠️ Se der erro, a mensagem diz o que falta (geralmente o compartilhamento ou a permissão).

---

## Dúvidas

- **Se o Google cair ou a credencial estiver errada**, o site continua funcionando normalmente;
  só deixa de sincronizar. Os erros ficam no log: `docker compose logs -f app` (linhas com `[google]`).
- **Não quero que compromissos do Google bloqueiem o site**: no `config.php`, use
  `'bloquear_pelo_google' => false`.
- **Editar o evento direto no Google** não muda o agendamento no site. Faça as mudanças pelo painel.
