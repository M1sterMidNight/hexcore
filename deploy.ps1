$repo = "E:\xampp\htdocs\hexcore"
$server = "root@178.105.161.151"
$remote = "/var/www/hexcore"

Write-Host ""
Write-Host "=== HEXCORE DEPLOY ===" -ForegroundColor Cyan

# 1. ficheiros modificados nao commitados
$modified = git -C $repo diff --name-only
if ($modified) {
    Write-Host ""
    Write-Host "AVISO: ficheiros modificados nao commitados:" -ForegroundColor Yellow
    $modified | ForEach-Object { Write-Host "  M  $_" -ForegroundColor Yellow }
}

# 2. ficheiros novos nao seguidos
$untracked = git -C $repo ls-files --others --exclude-standard
if ($untracked) {
    Write-Host ""
    Write-Host "AVISO: ficheiros novos nao adicionados ao git:" -ForegroundColor Yellow
    $untracked | ForEach-Object { Write-Host "  ?  $_" -ForegroundColor Yellow }
}

if ($modified -or $untracked) {
    Write-Host ""
    $resp = Read-Host "Ha alteracoes por commitar. Continuar mesmo assim? (s/N)"
    if ($resp -notmatch '^[sS]$') {
        Write-Host "Deploy cancelado." -ForegroundColor Red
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
