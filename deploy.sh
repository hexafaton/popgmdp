#!/usr/bin/env bash
# ==============================================================================
# One-Shot Deploy Script - Aplikasi Tagihan Internet (RT/RW Net)
# Kompatibel: Ubuntu 20.04 / 22.04 / 24.04 & Debian 11 / 12
# Penggunaan:
#   Interaktif : sudo bash deploy.sh
#   Otomatis   : sudo bash deploy.sh --port 80 --non-interactive
#   Dengan SSL : sudo bash deploy.sh --domain billing.example.com --ssl-email admin@example.com --non-interactive
# ==============================================================================

set -euo pipefail

# Warna output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
NC='\033[0m'

log_info()  { echo -e "${CYAN}[INFO]${NC} $1"; }
log_ok()    { echo -e "${GREEN}[OK]${NC} $1"; }
log_warn()  { echo -e "${YELLOW}[WARN]${NC} $1"; }
log_err()   { echo -e "${RED}[ERROR]${NC} $1"; }

if [[ "${EUID}" -ne 0 ]]; then
  log_err "Script ini harus dijalankan sebagai root. Gunakan: sudo bash deploy.sh"
  exit 1
fi

SOURCE_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Default konfigurasi
APP_DOMAIN=""
APP_PORT="80"
ENABLE_SSL="n"
SSL_MODE="none"
SSL_EMAIL=""
CF_CERT="/etc/ssl/cloudflare/origin.pem"
CF_KEY="/etc/ssl/cloudflare/origin.key"
DB_NAME="tagihan_internet"
DB_USER="tagihan_user"
DB_PASS=""
NON_INTERACTIVE="false"

# Parse argumen CLI
while [[ $# -gt 0 ]]; do
  case "$1" in
    --domain)          APP_DOMAIN="${2:-}"; shift 2 ;;
    --port)            APP_PORT="${2:-80}"; shift 2 ;;
    --ssl-email)       SSL_EMAIL="${2:-}"; ENABLE_SSL="y"; SSL_MODE="letsencrypt"; shift 2 ;;
    --cloudflare-ssl)  ENABLE_SSL="y"; SSL_MODE="cloudflare"; shift ;;
    --cf-cert)         CF_CERT="${2:-/etc/ssl/cloudflare/origin.pem}"; shift 2 ;;
    --cf-key)          CF_KEY="${2:-/etc/ssl/cloudflare/origin.key}"; shift 2 ;;
    --db-name)         DB_NAME="${2:-tagihan_internet}"; shift 2 ;;
    --db-user)         DB_USER="${2:-tagihan_user}"; shift 2 ;;
    --db-pass)         DB_PASS="${2:-}"; shift 2 ;;
    --non-interactive) NON_INTERACTIVE="true"; shift ;;
    -h|--help)
      echo "Penggunaan: sudo bash deploy.sh [opsi]"
      echo "  --domain DOMAIN        Domain aplikasi (opsional, kosong = akses via IP)"
      echo "  --port PORT            Port web Nginx (default: 80)"
      echo "  --ssl-email EMAIL      SSL Let's Encrypt (otomatis jika domain diisi)"
      echo "  --cloudflare-ssl       Gunakan Cloudflare Origin Cert (/etc/ssl/cloudflare/origin.pem & origin.key)"
      echo "  --cf-cert PATH         Path sertifikat Cloudflare Origin (default: /etc/ssl/cloudflare/origin.pem)"
      echo "  --cf-key PATH          Path private key Cloudflare Origin (default: /etc/ssl/cloudflare/origin.key)"
      echo "  --db-name NAME         Nama database (default: tagihan_internet)"
      echo "  --db-user USER         Username database (default: tagihan_user)"
      echo "  --db-pass PASS         Password database (kosong = generate acak)"
      echo "  --non-interactive      Jalankan tanpa prompt interaktif"
      exit 0
      ;;
    *)
      log_err "Opsi tidak dikenal: $1"
      exit 1
      ;;
  esac
done

echo "=================================================================="
echo "   DEPLOY OTOMATIS - APLIKASI TAGIHAN INTERNET (RT/RW NET)"
echo "=================================================================="

if [[ "${NON_INTERACTIVE}" != "true" ]]; then
  read -r -p "Masukkan Domain (kosongkan jika akses via IP VPS): " INPUT_DOMAIN || true
  [[ -n "${INPUT_DOMAIN}" ]] && APP_DOMAIN="${INPUT_DOMAIN}"

  read -r -p "Masukkan Port Web [default: ${APP_PORT}]: " INPUT_PORT || true
  [[ -n "${INPUT_PORT}" ]] && APP_PORT="${INPUT_PORT}"

  if [[ -n "${APP_DOMAIN}" && "${APP_PORT}" == "80" ]]; then
    echo "Pilih mode SSL untuk ${APP_DOMAIN}:"
    echo "  1) Cloudflare Origin SSL (Full Strict) -> butuh /etc/ssl/cloudflare/origin.pem & origin.key"
    echo "  2) Let's Encrypt (Certbot)"
    echo "  3) HTTP saja (pakai Cloudflare Flexible SSL atau tanpa SSL)"
    read -r -p "Pilihan [1/2/3, default 3]: " INPUT_SSL_CHOICE || true
    case "${INPUT_SSL_CHOICE}" in
      1)
        ENABLE_SSL="y"
        SSL_MODE="cloudflare"
        ;;
      2)
        ENABLE_SSL="y"
        SSL_MODE="letsencrypt"
        read -r -p "Email untuk sertifikat SSL (opsional, Enter untuk lewati): " INPUT_EMAIL || true
        SSL_EMAIL="${INPUT_EMAIL}"
        ;;
      *)
        ENABLE_SSL="n"
        SSL_MODE="none"
        ;;
    esac
  fi

  read -r -p "Nama Database [default: ${DB_NAME}]: " INPUT_DB_NAME || true
  [[ -n "${INPUT_DB_NAME}" ]] && DB_NAME="${INPUT_DB_NAME}"

  read -r -p "User Database [default: ${DB_USER}]: " INPUT_DB_USER || true
  [[ -n "${INPUT_DB_USER}" ]] && DB_USER="${INPUT_DB_USER}"

  read -r -s -p "Password Database (kosongkan = generate otomatis aman): " INPUT_DB_PASS || true
  echo ""
  [[ -n "${INPUT_DB_PASS}" ]] && DB_PASS="${INPUT_DB_PASS}"
fi

# Validasi port
if ! [[ "${APP_PORT}" =~ ^[0-9]+$ ]] || (( APP_PORT < 1 || APP_PORT > 65535 )); then
  log_err "Port tidak valid: ${APP_PORT}"
  exit 1
fi

# Tentukan direktori target web
# Jika repo di-clone di /root (tidak bisa diakses www-data), deploy ke /var/www/tagihan_internet
if [[ "${SOURCE_DIR}" == /root* ]]; then
  APP_DIR="/var/www/tagihan_internet"
else
  APP_DIR="${SOURCE_DIR}"
fi

# Jika config.local.php sudah ada dari deploy sebelumnya, pertahankan password DB lama jika DB_PASS tidak diisi ulang
EXISTING_CONF="${APP_DIR}/include/config.local.php"
if [[ -z "${DB_PASS}" && -f "${EXISTING_CONF}" ]]; then
  OLD_PASS=$(sed -n "s/^define('DB_PASS', '\([^']*\)');$/\1/p" "${EXISTING_CONF}" || true)
  if [[ -n "${OLD_PASS}" ]]; then
    DB_PASS="${OLD_PASS}"
    log_info "Menggunakan password database yang sudah tersimpan di config.local.php."
  fi
fi

if [[ -z "${DB_PASS}" ]]; then
  DB_PASS=$(tr -dc 'A-Za-z0-9' </dev/urandom | head -c 20 || openssl rand -hex 12)
fi

# ------------------------------------------------------------------------------
# 1. Setup Swap 2 GB (jika belum ada)
# ------------------------------------------------------------------------------
if [[ "$(swapon --show | wc -l)" -eq 0 ]]; then
  log_info "Membuat Swap file 2 GB untuk stabilitas RAM..."
  fallocate -l 2G /swapfile 2>/dev/null || dd if=/dev/zero of=/swapfile bs=1M count=2048 status=none
  chmod 600 /swapfile
  mkswap /swapfile >/dev/null
  swapon /swapfile
  if ! grep -q '/swapfile' /etc/fstab; then
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
  fi
  sysctl -w vm.swappiness=10 >/dev/null
  if ! grep -q 'vm.swappiness' /etc/sysctl.conf; then
    echo 'vm.swappiness=10' >> /etc/sysctl.conf
  fi
  log_ok "Swap 2 GB aktif."
else
  log_ok "Swap sudah tersedia, dilewati."
fi

# ------------------------------------------------------------------------------
# 2. Install Paket Server (Nginx, MariaDB, PHP-FPM, Firewall, Fail2Ban, Certbot)
# ------------------------------------------------------------------------------
export DEBIAN_FRONTEND=noninteractive
export NEEDRESTART_MODE=a
log_info "Memperbarui repositori dan menginstall Nginx, MariaDB, PHP-FPM, UFW, Fail2Ban..."
apt-get update -qq
apt-get install -y -qq \
  nginx \
  mariadb-server \
  mariadb-client \
  php-fpm \
  php-mysql \
  php-mbstring \
  php-gd \
  php-curl \
  php-xml \
  ufw \
  fail2ban \
  certbot \
  python3-certbot-nginx \
  rsync \
  curl \
  openssl >/dev/null

# Set timezone OS ke Asia/Jakarta
timedatectl set-timezone Asia/Jakarta 2>/dev/null || true

# Deteksi versi PHP & service PHP-FPM secara akurat (hindari symlink php-fpm.sock)
PHP_VER=""
if command -v php >/dev/null 2>&1; then
  PHP_VER=$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;' 2>/dev/null || true)
fi

PHP_SERVICE=""
if [[ -n "${PHP_VER}" ]] && systemctl list-unit-files | grep -q "^php${PHP_VER}-fpm\.service"; then
  PHP_SERVICE="php${PHP_VER}-fpm"
else
  PHP_SERVICE=$(systemctl list-unit-files | awk '/^php[0-9.]*-fpm\.service/{print $1}' | sort -V | tail -n 1 | sed 's/\.service$//')
  PHP_VER=$(echo "${PHP_SERVICE}" | sed -E 's/^php([0-9]+\.[0-9]+)-fpm$/\1/')
fi

if [[ -z "${PHP_SERVICE}" ]]; then
  log_err "Service PHP-FPM tidak ditemukan."
  exit 1
fi

systemctl enable --now "${PHP_SERVICE}"

PHP_FPM_SOCK="/run/php/php${PHP_VER}-fpm.sock"
if [[ ! -S "${PHP_FPM_SOCK}" ]]; then
  PHP_FPM_SOCK=$(find /run/php -maxdepth 1 -type s -name "php[0-9]*-fpm.sock" 2>/dev/null | sort -V | tail -n 1 || true)
fi
if [[ -z "${PHP_FPM_SOCK}" && -S "/run/php/php-fpm.sock" ]]; then
  PHP_FPM_SOCK="/run/php/php-fpm.sock"
fi

if [[ ! -S "${PHP_FPM_SOCK}" ]]; then
  log_err "Socket PHP-FPM tidak ditemukan di /run/php."
  exit 1
fi

log_ok "PHP-FPM terdeteksi: PHP ${PHP_VER} (${PHP_SERVICE} -> ${PHP_FPM_SOCK})"

# Optimasi konfigurasi PHP-FPM
PHP_INI="/etc/php/${PHP_VER}/fpm/php.ini"
if [[ -f "${PHP_INI}" ]]; then
  sed -i 's|^;*date\.timezone\s*=.*|date.timezone = Asia/Jakarta|' "${PHP_INI}"
  sed -i 's|^;*upload_max_filesize\s*=.*|upload_max_filesize = 8M|' "${PHP_INI}"
  sed -i 's|^;*post_max_size\s*=.*|post_max_size = 10M|' "${PHP_INI}"
  sed -i 's|^;*expose_php\s*=.*|expose_php = Off|' "${PHP_INI}"
fi

# ------------------------------------------------------------------------------
# 3. Sinkronisasi File Aplikasi (jika SOURCE_DIR di /root) & Atur Permission
# ------------------------------------------------------------------------------
if [[ "${APP_DIR}" != "${SOURCE_DIR}" ]]; then
  log_info "Menyalin aplikasi ke ${APP_DIR}..."
  mkdir -p "${APP_DIR}"
  rsync -a --delete \
    --exclude='.git' \
    --exclude='include/config.local.php' \
    --exclude='images/img_*' \
    "${SOURCE_DIR}/" "${APP_DIR}/"
  log_ok "File disinkronkan ke ${APP_DIR}."
fi

mkdir -p "${APP_DIR}/images"
chown -R www-data:www-data "${APP_DIR}/images"
chmod 755 "${APP_DIR}/images"
find "${APP_DIR}" -maxdepth 1 -name "*.php" -exec chmod 644 {} +

# ------------------------------------------------------------------------------
# 4. Konfigurasi MariaDB & Import Database
# ------------------------------------------------------------------------------
log_info "Mengkonfigurasi database MariaDB..."
systemctl enable --now mariadb

mysql -u root <<EOF
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
EOF

# Import SQL hanya jika tabel tb_user belum ada (aman saat re-deploy/update)
TABLE_EXISTS=$(mysql -N -B -u root -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${DB_NAME}' AND table_name='tb_user';")
if [[ "${TABLE_EXISTS}" -eq 0 ]]; then
  if [[ -f "${APP_DIR}/database/tagihan_internet.sql" ]]; then
    mysql -u root "${DB_NAME}" < "${APP_DIR}/database/tagihan_internet.sql"
    log_ok "Schema & data awal berhasil di-import ke database '${DB_NAME}'."
  else
    log_err "File database/tagihan_internet.sql tidak ditemukan!"
    exit 1
  fi
else
  log_ok "Tabel database '${DB_NAME}' sudah ada, data existing dipertahankan."
fi

# Tulis include/config.local.php
cat > "${APP_DIR}/include/config.local.php" <<EOF
<?php
// Dihasilkan otomatis oleh deploy.sh pada $(date '+%Y-%m-%d %H:%M:%S %Z')
define('DB_HOST', 'localhost');
define('DB_USER', '${DB_USER}');
define('DB_PASS', '${DB_PASS}');
define('DB_NAME', '${DB_NAME}');
EOF
chown root:www-data "${APP_DIR}/include/config.local.php"
chmod 640 "${APP_DIR}/include/config.local.php"
log_ok "Konfigurasi koneksi DB ditulis ke ${APP_DIR}/include/config.local.php."

# ------------------------------------------------------------------------------
# 5. Konfigurasi Nginx
# ------------------------------------------------------------------------------
log_info "Mengkonfigurasi Nginx pada port ${APP_PORT}..."

if [[ -n "${APP_DOMAIN}" ]]; then
  if [[ "${APP_DOMAIN}" == www.* ]]; then
    SERVER_NAME="${APP_DOMAIN}"
  else
    SERVER_NAME="${APP_DOMAIN} www.${APP_DOMAIN}"
  fi
else
  SERVER_NAME="_"
fi

NGINX_CONF="/etc/nginx/sites-available/tagihan_internet"
SSL_STATUS="Tidak aktif (HTTP)"

if [[ "${SSL_MODE}" == "cloudflare" ]]; then
  if [[ ! -f "${CF_CERT}" || ! -f "${CF_KEY}" ]]; then
    log_err "File Cloudflare Origin Certificate tidak ditemukan:"
    echo "  Cert : ${CF_CERT}"
    echo "  Key  : ${CF_KEY}"
    echo "Buat sertifikat di Cloudflare (SSL/TLS -> Origin Server -> Create Certificate), lalu simpan ke dua path di atas."
    exit 1
  fi
  chmod 600 "${CF_KEY}"
  chmod 644 "${CF_CERT}"
fi

# Blok lokasi bersama untuk aplikasi
APP_LOCATIONS=$(cat <<LOC
    root ${APP_DIR};
    index index.php index.html;

    client_max_body_size 10M;

    # Header keamanan dasar
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Restore IP asli pengunjung di balik proxy Cloudflare
    set_real_ip_from 173.245.48.0/20;
    set_real_ip_from 103.21.244.0/22;
    set_real_ip_from 103.22.200.0/22;
    set_real_ip_from 103.31.4.0/22;
    set_real_ip_from 141.101.64.0/18;
    set_real_ip_from 108.162.192.0/18;
    set_real_ip_from 190.93.240.0/20;
    set_real_ip_from 188.114.96.0/20;
    set_real_ip_from 197.234.240.0/22;
    set_real_ip_from 198.41.128.0/17;
    set_real_ip_from 162.158.0.0/15;
    set_real_ip_from 104.16.0.0/13;
    set_real_ip_from 104.24.0.0/14;
    set_real_ip_from 172.64.0.0/13;
    set_real_ip_from 131.0.72.0/22;
    real_ip_header CF-Connecting-IP;

    # Blokir akses langsung ke folder/file sensitif
    location ~* ^/(database|include)/ {
        deny all;
        return 403;
    }

    location ~* /(\.git|\.gitignore|\.env|deploy\.sh) {
        deny all;
        return 403;
    }

    # Blokir eksekusi file PHP di dalam folder upload images/
    location ~* ^/images/.*\.php\$ {
        deny all;
        return 403;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$args;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_FPM_SOCK};
        fastcgi_read_timeout 60;
    }

    location ~* \.(css|js|jpg|jpeg|png|gif|ico|svg|woff|woff2|ttf|eot)\$ {
        expires 7d;
        access_log off;
    }
LOC
)

if [[ "${SSL_MODE}" == "cloudflare" ]]; then
  cat > "${NGINX_CONF}" <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${SERVER_NAME};
    return 301 https://\$host\$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name ${SERVER_NAME};

    ssl_certificate ${CF_CERT};
    ssl_certificate_key ${CF_KEY};
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers on;

${APP_LOCATIONS}
}
EOF
  SSL_STATUS="Aktif (Cloudflare Origin SSL - Full Strict)"
else
  cat > "${NGINX_CONF}" <<EOF
server {
    listen ${APP_PORT};
    listen [::]:${APP_PORT};
    server_name ${SERVER_NAME};

${APP_LOCATIONS}
}
EOF
fi

ln -sf "${NGINX_CONF}" /etc/nginx/sites-enabled/tagihan_internet

# Hapus site default Nginx jika memakai port 80 atau Cloudflare SSL agar tidak bentrok
if [[ ( "${APP_PORT}" == "80" || "${SSL_MODE}" == "cloudflare" ) && -e /etc/nginx/sites-enabled/default ]]; then
  rm -f /etc/nginx/sites-enabled/default
fi

nginx -t
systemctl enable --now "${PHP_SERVICE}"
systemctl restart "${PHP_SERVICE}"
systemctl enable --now nginx
systemctl restart nginx
log_ok "Nginx & ${PHP_SERVICE} berjalan normal."

# ------------------------------------------------------------------------------
# 6. Konfigurasi Firewall (UFW) & Fail2Ban
# ------------------------------------------------------------------------------
log_info "Mengatur firewall (UFW) dan Fail2Ban..."
SSH_PORT=$(ss -tlpn 2>/dev/null | awk '/sshd/{gsub(/.*:/,"",$4); print $4; exit}' || echo "22")
[[ -z "${SSH_PORT}" ]] && SSH_PORT="22"

ufw allow "${SSH_PORT}/tcp" >/dev/null
ufw allow "${APP_PORT}/tcp" >/dev/null

if [[ "${ENABLE_SSL}" == "y" && -n "${APP_DOMAIN}" ]]; then
  ufw allow 80/tcp >/dev/null
  ufw allow 443/tcp >/dev/null
fi

ufw --force enable >/dev/null
systemctl enable --now fail2ban
log_ok "UFW aktif (SSH:${SSH_PORT}, Web:${APP_PORT}) & Fail2Ban aktif."

# ------------------------------------------------------------------------------
# 7. Setup SSL Let's Encrypt (jika mode letsencrypt)
# ------------------------------------------------------------------------------
if [[ "${SSL_MODE}" == "letsencrypt" && -n "${APP_DOMAIN}" && "${APP_PORT}" == "80" ]]; then
  log_info "Meminta sertifikat SSL Let's Encrypt untuk ${APP_DOMAIN}..."
  CERTBOT_ARGS=(--nginx -d "${APP_DOMAIN}" --non-interactive --agree-tos --redirect)
  if [[ -n "${SSL_EMAIL}" ]]; then
    CERTBOT_ARGS+=(-m "${SSL_EMAIL}")
  else
    CERTBOT_ARGS+=(--register-unsafely-without-email)
  fi

  if certbot "${CERTBOT_ARGS[@]}"; then
    SSL_STATUS="Aktif (HTTPS Let's Encrypt)"
    log_ok "SSL berhasil dipasang untuk ${APP_DOMAIN}!"
  else
    SSL_STATUS="Gagal (pastikan DNS domain sudah mengarah ke IP VPS, lalu jalankan: certbot --nginx -d ${APP_DOMAIN})"
    log_warn "${SSL_STATUS}"
  fi
fi

# ------------------------------------------------------------------------------
# 8. Setup Cron Auto-Backup Database Harian (Jam 02:00 WIB)
# ------------------------------------------------------------------------------
log_info "Menyiapkan auto-backup database harian..."
mkdir -p /var/backups/tagihan_internet

cat > /usr/local/bin/backup-tagihan-db.sh <<EOF
#!/usr/bin/env bash
set -euo pipefail
BACKUP_DIR="/var/backups/tagihan_internet"
mkdir -p "\${BACKUP_DIR}"
TIMESTAMP=\$(date +%Y%m%d_%H%M%S)
mysqldump -u '${DB_USER}' -p'${DB_PASS}' '${DB_NAME}' | gzip > "\${BACKUP_DIR}/${DB_NAME}_\${TIMESTAMP}.sql.gz"
find "\${BACKUP_DIR}" -type f -name "*.sql.gz" -mtime +14 -delete
EOF
chmod 700 /usr/local/bin/backup-tagihan-db.sh

cat > /etc/cron.d/tagihan-internet-backup <<EOF
0 2 * * * root /usr/local/bin/backup-tagihan-db.sh >/dev/null 2>&1
EOF
chmod 644 /etc/cron.d/tagihan-internet-backup
log_ok "Backup harian aktif di /var/backups/tagihan_internet (retensi 14 hari)."

# ------------------------------------------------------------------------------
# 9. Ringkasan Deploy
# ------------------------------------------------------------------------------
SERVER_IP=$(curl -4 -fsS --max-time 3 https://ifconfig.me 2>/dev/null || hostname -I | awk '{print $1}')
if [[ -n "${APP_DOMAIN}" ]]; then
  if [[ "${SSL_STATUS}" == Aktif* ]]; then
    ACCESS_URL="https://${APP_DOMAIN}"
  elif [[ "${APP_PORT}" == "80" ]]; then
    ACCESS_URL="http://${APP_DOMAIN}"
  else
    ACCESS_URL="http://${APP_DOMAIN}:${APP_PORT}"
  fi
else
  if [[ "${APP_PORT}" == "80" ]]; then
    ACCESS_URL="http://${SERVER_IP}"
  else
    ACCESS_URL="http://${SERVER_IP}:${APP_PORT}"
  fi
fi

echo ""
echo "=================================================================="
echo -e "${GREEN}DEPLOY SELESAI & APLIKASI SIAP DIGUNAKAN!${NC}"
echo "=================================================================="
echo " URL Akses     : ${ACCESS_URL}"
echo " Direktori Web : ${APP_DIR}"
echo " Port Nginx    : ${APP_PORT}"
echo " Status SSL    : ${SSL_STATUS}"
echo " Database      : ${DB_NAME}"
echo " DB User       : ${DB_USER}"
echo " DB Password   : ${DB_PASS}"
echo " Login Default : username = admin | password = admin"
echo "                 (Segera ubah password setelah login pertama!)"
echo " Backup Harian : /var/backups/tagihan_internet (jam 02:00 WIB)"
echo "=================================================================="
echo " Untuk update dari GitHub di lain waktu:"
echo "   cd ${SOURCE_DIR} && git pull && sudo bash deploy.sh --non-interactive"
echo "=================================================================="
