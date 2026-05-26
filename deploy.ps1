$repo = "E:\xampp\htdocs\hexcore"
$server = "root@178.105.161.151"
$remote = "/var/www/hexcore"

Write-Host ""
Write-Host "=== HEXCORE DEPLOY ===" -ForegroundColor Cyan

# 1. ficheiros modificados ou novos
$modified  = git -C $repo diff --name-only
$untracked = git -C $repo ls-files --others --exclude-standard

if ($modified -or $untracked) {
    Write-Host ""
    if ($modified) {
        Write-Host "Ficheiros modificados:" -ForegroundColor Yellow
        $modified | ForEach-Object { Write-Host "  M  $_" -ForegroundColor Yellow }
    }
    if ($untracked) {
        Write-Host "Ficheiros novos:" -ForegroundColor Yellow
        $untracked | ForEach-Object { Write-Host "  ?  $_" -ForegroundColor Yellow }
    }

    Write-Host ""
    Write-Host "Tipo de alteracao:" -ForegroundColor Cyan
    Write-Host "  1. feat   (nova funcionalidade)"
    Write-Host "  2. fix    (correcao de bug)"
    Write-Host "  3. update (atualizacao)"
    Write-Host ""
    $tipo = Read-Host "Escolha (1/2/3)"

    switch ($tipo) {
        "1" { $prefix = "feat" }
        "2" { $prefix = "fix" }
        "3" { $prefix = "update" }
        default {
            Write-Host "Opcao invalida. Deploy cancelado." -ForegroundColor Red
            exit 1
        }
    }

    $descricao = Read-Host "Descricao"
    if (-not $descricao) {
        Write-Host "Descricao vazia. Deploy cancelado." -ForegroundColor Red
        exit 1
    }

    $mensagem = "${prefix}: ${descricao}"

    Write-Host ""
    Write-Host "A fazer commit: '$mensagem'" -ForegroundColor Cyan
    git -C $repo add .
    git -C $repo commit -m $mensagem
    if ($LASTEXITCODE -ne 0) {
        Write-Host "Commit falhou." -ForegroundColor Red
        exit 1
    }
}

# 3. commits locais por enviar
$ahead = git -C $repo rev-list origin/master..HEAD --count
if ($ahead -gt 0) {
    Write-Host ""
    Write-Host "$ahead commit(s) por enviar para o GitHub..." -ForegroundColor Cyan
}

# 4. push
Write-Host ""
Write-Host "A fazer push..." -ForegroundColor Cyan
git -C $repo push origin master
if ($LASTEXITCODE -ne 0) {
    Write-Host "Push falhou." -ForegroundColor Red
    exit 1
}

# 5. pull no servidor
Write-Host ""
Write-Host "A atualizar o servidor..." -ForegroundColor Cyan
ssh $server "cd $remote && git pull"
if ($LASTEXITCODE -ne 0) {
    Write-Host "Pull no servidor falhou." -ForegroundColor Red
    exit 1
}

# 6. garantir ficheiros de seguranca que nao estao no git
ssh $server @"
# uploads/.htaccess — bloquear execucao de PHP em uploads
if [ ! -f $remote/uploads/.htaccess ]; then
    mkdir -p $remote/uploads
    cat > $remote/uploads/.htaccess << 'HTEOF'
<FilesMatch "\.php$">
    Require all denied
</FilesMatch>
HTEOF
    echo '  uploads/.htaccess criado'
fi
# pasta avatars
mkdir -p $remote/uploads/avatars
chown -R www-data:www-data $remote/uploads
"@

Write-Host ""
Write-Host "Deploy concluido!" -ForegroundColor Green
Write-Host ""
