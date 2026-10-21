#!/usr/bin/env bash
# Operacion manual del VPS. No se ejecuta ninguna accion al instalarlo.
set -euo pipefail
usage() {
  cat <<'EOF'
Uso: operacion.sh [--config ARCHIVO] [--dry-run] ACCION
Acciones:
  estado             Servicios, disco, memoria, contenedor y HTTP /up
  reiniciar-gmail    Reinicia el contenedor existente y comprueba su estado
  reiniciar-web      Valida nginx, reinicia PHP-FPM y recarga nginx
  reiniciar-bd       Reinicia SOLO MySQL/MariaDB (interrumpe conexiones)
  reiniciar-cron     Reinicia cron (no repite trabajos omitidos)
  reiniciar-servidor --confirmar-reinicio
--dry-run imprime comandos sin ejecutarlos. Requiere configuracion completa.
EOF
}
fail() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
config=/etc/skyfree-operacion.conf
dry_run=false
action=''
confirmed=false
while (($#)); do
  case "$1" in
    --config) (($# >= 2)) || fail 'Falta archivo de configuracion'; config=$2; shift 2 ;;
    --dry-run) dry_run=true; shift ;;
    --confirmar-reinicio) confirmed=true; shift ;;
    -h|--help) usage; exit 0 ;;
    estado|reiniciar-gmail|reiniciar-web|reiniciar-bd|reiniciar-cron|reiniciar-servidor)
      [[ -z "$action" ]] || fail 'Usa una sola accion'; action=$1; shift ;;
    *) fail "Argumento desconocido: $1" ;;
  esac
done
[[ -n "$action" ]] || { usage; exit 1; }
[[ -f "$config" ]] || fail "Copia y completa operacion.conf.example en $config"
# Es codigo de shell, no aceptar archivos editables por usuarios sin privilegios.
if [[ $EUID -eq 0 ]]; then
  [[ $(stat -c %u "$config") == 0 ]] || fail 'La configuracion debe pertenecer a root'
  mode=$(stat -c %a "$config")
  (( (8#$mode & 8#022) == 0 )) || fail 'La configuracion no puede permitir escritura a grupo/otros'
fi
source "$config"
for key in APP_DIR COMPOSE_DIR COMPOSE_FILE APP_USER PHP_BIN PHP_FPM_SERVICE WEB_SERVICE DB_SERVICE CRON_SERVICE HEALTH_URL; do
  [[ -n "${!key:-}" && ${!key} != *COMPLETAR* ]] || fail "Completa $key en $config"
done
[[ $APP_DIR == /* && $COMPOSE_DIR == /* && $PHP_BIN == /* ]] || fail 'Usa rutas absolutas'
[[ $WEB_SERVICE == nginx ]] || fail 'Este procedimiento web requiere nginx'
[[ $HEALTH_URL == https://* ]] || fail 'HEALTH_URL debe usar HTTPS'
if ! $dry_run; then
  [[ $EUID -eq 0 ]] || fail 'Ejecuta con sudo, o usa --dry-run'
fi
run() {
  printf '+'; printf ' %q' "$@"; printf '\n'
  if ! $dry_run; then "$@"; fi
}
compose() { run docker compose --project-directory "$COMPOSE_DIR" -f "$COMPOSE_DIR/$COMPOSE_FILE" "$@"; }
health() { run curl --fail --silent --show-error --location --max-time 20 --output /dev/null "$HEALTH_URL"; }
compose_ready() {
  if ! $dry_run; then
    [[ -f "$COMPOSE_DIR/$COMPOSE_FILE" ]] || fail 'No existe el archivo Compose configurado'
    docker compose --project-directory "$COMPOSE_DIR" -f "$COMPOSE_DIR/$COMPOSE_FILE" config --quiet
  fi
}
case "$action" in
  estado)
    result=0
    for unit in "$WEB_SERVICE" "$PHP_FPM_SERVICE" "$DB_SERVICE" "$CRON_SERVICE" docker; do
      run systemctl is-active "$unit" || result=1
    done
    run df -h / || result=1
    run free -h || result=1
    compose_ready
    compose ps --all || result=1
    run docker inspect --format '{{.State.Status}} reinicios={{.RestartCount}} politica={{.HostConfig.RestartPolicy.Name}}' sky-gmail-import-service || result=1
    if ! $dry_run; then
      [[ $(docker inspect --format '{{.State.Running}}' sky-gmail-import-service 2>/dev/null) == true ]] || result=1
    fi
    health || result=1
    printf 'Un proceso activo no garantiza importaciones correctas. Revisa logs y ultima importacion en el portal.\n'
    exit "$result"
    ;;
  reiniciar-gmail)
    compose_ready
    compose restart gmail-import-service
    compose ps --all
    if ! $dry_run; then
      sleep 5
      [[ $(docker inspect --format '{{.State.Running}}' sky-gmail-import-service) == true ]] || fail 'Gmail no permanece activo; revisa logs'
    fi
    printf 'Revisa los logs durante el siguiente ciclo; RUN_ON_START puede importar al arrancar.\n'
    ;;
  reiniciar-web)
    # Validar todas las unidades antes de interrumpir PHP.
    run systemctl cat "$PHP_FPM_SERVICE"
    run nginx -t
    run systemctl restart "$PHP_FPM_SERVICE"
    run systemctl reload "$WEB_SERVICE"
    run systemctl is-active "$PHP_FPM_SERVICE" "$WEB_SERVICE"
    health
    ;;
  reiniciar-bd)
    run systemctl restart "$DB_SERVICE"
    run systemctl is-active "$DB_SERVICE"
    printf 'Comprueba las tres conexiones con comprobar-bd.php.\n'
    ;;
  reiniciar-cron)
    run systemctl restart "$CRON_SERVICE"
    run systemctl is-active "$CRON_SERVICE"
    ;;
  reiniciar-servidor)
    $confirmed || fail 'El reinicio corta el portal y SSH. Agrega --confirmar-reinicio'
    run systemctl reboot
    ;;
esac
