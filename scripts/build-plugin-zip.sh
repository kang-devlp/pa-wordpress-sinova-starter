#!/usr/bin/env sh
set -eu

ROOT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)"
STAGE_DIR="$(mktemp -d)"
PKG_DIR="$STAGE_DIR/pa-sinova-starter"
OUT_ZIP="$ROOT_DIR/dist/pa-sinova-starter.zip"

trap 'rm -rf "$STAGE_DIR"' EXIT

mkdir -p "$PKG_DIR/wordpress-mu-plugins/admin" "$PKG_DIR/wordpress-mu-plugins/assets" "$PKG_DIR/wordpress-templates" "$PKG_DIR/docs" "$ROOT_DIR/dist"

cp "$ROOT_DIR/wordpress-plugin-wrapper/pa-sinova-starter.php" "$PKG_DIR/pa-sinova-starter.php"
cp "$ROOT_DIR/wordpress-mu-plugins/"*.php "$PKG_DIR/wordpress-mu-plugins/"
cp "$ROOT_DIR/wordpress-mu-plugins/admin/"*.php "$PKG_DIR/wordpress-mu-plugins/admin/"
# Cegah bug WordPress Plugin_Upgrader::plugin_info() ("The plugin does not have a valid header."):
# hanya pa-sinova-starter.php di root ZIP yang boleh memiliki header "Plugin Name:".
for f in "$PKG_DIR/wordpress-mu-plugins/"*.php "$PKG_DIR/wordpress-mu-plugins/admin/"*.php; do
  sed 's/^\([[:space:]]*\*[[:space:]]*\)Plugin Name:/\1Module Name:/' "$f" > "$f.tmp" && mv "$f.tmp" "$f"
done
cp "$ROOT_DIR/wordpress-mu-plugins/assets/"* "$PKG_DIR/wordpress-mu-plugins/assets/"
cp "$ROOT_DIR/wordpress-templates/beranda-blocks-starter.html" "$PKG_DIR/wordpress-templates/"
cp "$ROOT_DIR/docs/SINOVA-URL-MAP.csv" "$PKG_DIR/docs/"
cp "$ROOT_DIR/version.json" "$ROOT_DIR/LICENSE" "$ROOT_DIR/README.md" "$ROOT_DIR/CHANGELOG.md" "$PKG_DIR/"

# Bersihkan field penandatanganan rilis yang mengikat hash ZIP dari salinan internal paket
if command -v python3 >/dev/null 2>&1; then
  python3 - "$PKG_DIR/version.json" <<'PY'
import json, sys
p = sys.argv[1]
with open(p, "r", encoding="utf-8") as f:
    d = json.load(f)
for k in ("files_sha256", "zip_sha256", "sig_algo", "signature_ed25519", "signed_at"):
    d.pop(k, None)
with open(p, "w", encoding="utf-8") as f:
    json.dump(d, f, indent=2, ensure_ascii=False)
    f.write("\n")
PY
elif command -v php >/dev/null 2>&1; then
  php -r '
    $p = $argv[1];
    $d = json_decode((string) file_get_contents($p), true);
    if (is_array($d)) {
      unset($d["files_sha256"], $d["zip_sha256"], $d["sig_algo"], $d["signature_ed25519"], $d["signed_at"]);
      file_put_contents($p, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    }
  ' "$PKG_DIR/version.json"
fi

rm -f "$OUT_ZIP"
(cd "$STAGE_DIR" && zip -qr "$OUT_ZIP" pa-sinova-starter)

echo "Paket plugin berhasil dibuat: $OUT_ZIP"
ls -lh "$OUT_ZIP"
