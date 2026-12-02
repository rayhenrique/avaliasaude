# Changelog — AvaliaSaúde

O histórico oficial de versões é gerado automaticamente pelo `semantic-release` a partir das mensagens de commit convencionais enviadas à branch `main`.

- **Releases:** https://github.com/rayhenrique/avaliasaude/releases
- **Tags:** https://github.com/rayhenrique/avaliasaude/tags

## Como funciona

1. Um push para `main` dispara o workflow `.github/workflows/release.yml`.
2. O workflow valida todas as mensagens de commit com o `commitlint`.
3. Se todas forem válidas, o `semantic-release` calcula a próxima versão SemVer com base nos commits desde a última tag.
4. Uma tag `vX.Y.Z` e uma GitHub Release são criadas automaticamente.
5. As notas da release são organizadas em Novidades, Correções, Melhorias, Documentação e Manutenção.

A versão oficial é sempre a última tag Git. O `package.json` e o `package-lock.json` não são atualizados a cada release.

## Versão atual

Consulte a release mais recente em https://github.com/rayhenrique/avaliasaude/releases ou execute:

```bash
git fetch --tags
git describe --tags --abbrev=0
```

## Relação com o deploy

A criação de uma tag ou release **não** atualiza a VPS, não executa migrations e não chama o `deploy.sh`. A atualização da VPS continua sendo uma ação manual, conforme o [deploy.md](deploy.md).
