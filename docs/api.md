# API do Tá na Garagem

Referência da API REST implementada pelo backend Laravel. Em desenvolvimento local, a URL base é:

```text
http://localhost:8081/api
```

As respostas e exemplos usam JSON, exceto o envio de fotos, que usa `multipart/form-data`.

## Autenticação

As rotas protegidas usam Laravel Sanctum. Envie o token recebido no login em todas as chamadas autenticadas:

```http
Authorization: Bearer SEU_TOKEN
Accept: application/json
```

Um token ausente ou inválido retorna `401`. O endpoint de logout revoga o token usado na chamada.

## Endpoints públicos

| Método | Caminho              | Descrição                                                              |
| ------ | -------------------- | ---------------------------------------------------------------------- |
| GET    | `/vehicles`          | Busca e pagina anúncios ativos.                                        |
| GET    | `/vehicles/featured` | Retorna anúncios em destaque e completa a lista com anúncios recentes. |
| GET    | `/vehicles/{id}`     | Detalhes de um anúncio ativo.                                          |
| GET    | `/categories`        | Categorias disponíveis e suas contagens.                               |
| GET    | `/plans`             | Planos ativos para pessoa ou loja.                                     |

### Busca de veículos

`GET /vehicles` aceita os seguintes parâmetros opcionais:

| Parâmetro                | Descrição                                                                   |
| ------------------------ | --------------------------------------------------------------------------- |
| `q`                      | Busca por marca, modelo ou versão; considera até cinco palavras.            |
| `category`               | `car`, `motorcycle`, `utility`, `van` ou `truck`.                           |
| `brand`, `model`         | Marca e modelo.                                                             |
| `city`, `state`          | Cidade e UF (duas letras).                                                  |
| `min_price`, `max_price` | Limites de preço em centavos.                                               |
| `min_year`, `max_year`   | Limites de ano do modelo.                                                   |
| `fuel`                   | `gasoline`, `ethanol`, `flex`, `diesel`, `electric`, `hybrid` ou `cng`.     |
| `transmission`           | `manual`, `automatic`, `cvt` ou `automated`.                                |
| `seller_type`            | `person` ou `store`.                                                        |
| `single_owner`           | Booleano; filtra veículos de único dono quando verdadeiro.                  |
| `sort`                   | `recent` (padrão), `price_asc`, `price_desc`, `year_desc` ou `mileage_asc`. |
| `per_page`               | Itens por página, de 1 a 48 (padrão: 20).                                   |
| `page`                   | Número da página.                                                           |

Exemplo:

```http
GET /api/vehicles?category=car&state=MS&min_price=3000000&sort=price_asc
```

Listagens paginadas usam o formato de paginação do Laravel e mantêm os filtros nos links de página. O card público inclui, entre outros campos, `id`, `title`, `brand`, `model`, `price_cents`, `city`, `state`, `seller_type`, `featured` e `cover_url`.

Para destaques, `limit` é opcional e aceita de 1 a 24 (padrão: 8). Para planos, `for` pode ser `person` ou `store`; sem ele, a API retorna todos os planos ativos. Valores monetários e limites dos planos são retornados em centavos e unidades, respectivamente.

## Conta e sessão

| Método | Caminho     | Autenticação | Descrição                                   |
| ------ | ----------- | ------------ | ------------------------------------------- |
| POST   | `/register` | Não          | Cria uma conta de pessoa ou loja.           |
| POST   | `/login`    | Não          | Valida credenciais e emite um token.        |
| GET    | `/me`       | Sim          | Retorna usuário, plano e situação da conta. |
| POST   | `/me/photo` | Sim          | Atualiza a foto do perfil (JPG, PNG ou WebP, até 2 MB). |
| POST   | `/logout`   | Sim          | Revoga o token atual.                       |

### Cadastro

Campos obrigatórios: `name`, `email`, `password`, `password_confirmation`, `type`, `cpf`, `phone`, `city` e `state`. `type` aceita `person` ou `store`. Para lojas, `company_name` e `cnpj` também são obrigatórios. CPF e CNPJ devem ser válidos. O backend remove a pontuação: o CPF fica só com dígitos e o CNPJ com letras maiúsculas e números (o formato alfanumérico da Receita Federal, em vigor desde julho de 2026, é aceito).

Exemplo para pessoa:

```json
{
  "name": "Ana da Silva",
  "email": "ana@example.com",
  "password": "senha-segura",
  "password_confirmation": "senha-segura",
  "type": "person",
  "cpf": "12345678909",
  "phone": "67999990000",
  "city": "Campo Grande",
  "state": "MS"
}
```

O cadastro de loja consulta o CNPJ. Se a consulta externa estiver indisponível, o cadastro pode ser aceito como pendente; uma loja só pode publicar depois de aprovada.

### Login e usuário atual

Login recebe `email` e `password`:

```json
{
  "email": "ana@example.com",
  "password": "senha-segura"
}
```

A resposta contém `token` e `user`. `GET /me` também retorna `store_status`, `plan`, `active_vehicles` e `can_publish`.
O usuário inclui `profile_photo_url`, que é `null` até uma foto ser enviada. Para atualizar a foto, envie o arquivo no campo `photo` como `multipart/form-data` para `POST /me/photo`.

## Anúncios da conta autenticada

Todas as rotas desta seção exigem token. Os recursos são limitados aos anúncios pertencentes ao usuário autenticado.

| Método | Caminho                              | Descrição                                       |
| ------ | ------------------------------------ | ----------------------------------------------- |
| GET    | `/my/vehicles`                       | Lista os anúncios da conta, 20 por página.      |
| POST   | `/my/vehicles`                       | Cria um rascunho.                               |
| GET    | `/my/vehicles/{id}`                  | Consulta um anúncio próprio.                    |
| PUT    | `/my/vehicles/{id}`                  | Atualiza um anúncio próprio.                    |
| DELETE | `/my/vehicles/{id}`                  | Remove o anúncio e suas fotos.                  |
| POST   | `/my/vehicles/{id}/publish`          | Publica ou reativa um anúncio.                  |
| POST   | `/my/vehicles/{id}/pause`            | Pausa um anúncio ativo.                         |
| POST   | `/my/vehicles/{id}/sold`             | Marca um anúncio ativo ou pausado como vendido. |
| POST   | `/my/vehicles/{id}/photos`           | Envia uma ou mais fotos.                        |
| PUT    | `/my/vehicles/{id}/photos/order`     | Atualiza a ordem das fotos.                     |
| DELETE | `/my/vehicles/{id}/photos/{photoId}` | Remove uma foto.                                |

Para criar ou atualizar um anúncio, envie:

| Campo                            | Regras principais                                                  |
| -------------------------------- | ------------------------------------------------------------------ |
| `category`                       | Categoria listada na seção de busca.                               |
| `brand`, `model`                 | Obrigatórios; até 100 caracteres.                                  |
| `version`                        | Opcional; até 150 caracteres.                                      |
| `year_manufacture`, `year_model` | Obrigatórios; ano do modelo não pode preceder o ano de fabricação. |
| `mileage`                        | Obrigatório; entre 0 e 2.000.000.                                  |
| `fuel`, `transmission`           | Valores listados na seção de busca.                                |
| `color`                          | Opcional; até 50 caracteres.                                       |
| `single_owner`                   | Booleano opcional.                                                 |
| `price_cents`                    | Obrigatório; de 100 a 500.000.000 centavos.                        |
| `city`, `state`                  | Obrigatórios; UF com duas letras.                                  |
| `description`                    | Opcional; até 5.000 caracteres.                                    |

Anúncios são criados como rascunhos. Para publicar, é necessário ter ao menos uma foto e espaço dentro do limite do plano. Uma loja pendente de aprovação não pode publicar. Anúncios vendidos não podem ser editados nem republicados.

Fotos aceitam arquivos JPG, JPEG, PNG ou WebP de até 8 MB cada, com no máximo 10 por anúncio. Envie o campo `photos[]` como arquivo(s) multipartes. Para ordenar, envie JSON com todos os IDs das fotos, sem repetição:

```json
{
  "photo_ids": [12, 8, 15]
}
```

A primeira foto da lista passa a ser a capa. Para remover a última foto de um anúncio ativo, pause-o antes.

## Erros e limites de requisição

Erros de validação retornam `422` com uma mensagem e detalhes em `errors`, por campo. A consulta pública de detalhes retorna `404` para anúncios inexistentes ou não ativos. Nas rotas autenticadas, anúncios que não pertencem ao usuário atual também retornam `404`.

Limites implementados por IP:

- Rotas públicas: 120 requisições por minuto.
- Cadastro: 10 requisições por minuto.
- Login: 5 requisições por minuto.
- Envio de fotos: 30 requisições por minuto.
