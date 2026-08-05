#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
PORT="${1:-8765}"
php -S 127.0.0.1:"$PORT" -t "$ROOT" >"/tmp/dataform_browser_smoke_server.log" 2>&1 &
PID=$!
trap 'kill $PID 2>/dev/null || true' EXIT
sleep 1
python3 - "$PORT" "$ROOT/tests/browser_smoke/RESULTS.json" <<'PY'
import json,sys,urllib.request,urllib.error
port=sys.argv[1]; out=sys.argv[2]
paths=['/','/install/','/login','/admin']
results=[]
for path in paths:
    try:
        r=urllib.request.urlopen(f'http://127.0.0.1:{port}{path}',timeout=10)
        code=r.status; body=r.read(200000).decode('utf-8','replace')
    except urllib.error.HTTPError as e:
        code=e.code; body=e.read(200000).decode('utf-8','replace')
    except Exception as e:
        results.append({'path':path,'ok':False,'detail':str(e)}); continue
    ok=code in (200,302,303,401,403) and '<html' in body.lower()
    results.append({'path':path,'ok':ok,'status':code,'bytes':len(body)})
passed=sum(1 for x in results if x['ok'])
data={'status':'passed' if passed==len(results) else 'failed','passed':passed,'total':len(results),'results':results}
open(out,'w').write(json.dumps(data,indent=2,ensure_ascii=False)+'\n')
print(json.dumps(data,ensure_ascii=False))
sys.exit(0 if data['status']=='passed' else 1)
PY
