"""Opt-in local PHP/Twig -> Chromium -> actual GlitchTip/PostgreSQL verification.
Start tests/Telemetry/router.php with local deployment environment first.
Never uses production credentials, API or business database.
"""
import json
import os
from pathlib import Path
import subprocess
import time
from urllib.parse import urlsplit
from playwright.sync_api import sync_playwright

PANEL=Path(__file__).resolve().parents[2]
OPS=Path(os.getenv('OPS_REPO',str(PANEL.parent/'TFB-Ops')))
BASE=os.getenv('PANEL_DIAGNOSTICS_TEST_URL','http://127.0.0.1:8094')
OUT=OPS/'work'/'panel-diagnostics'
OUT.mkdir(parents=True,exist_ok=True)
events=[]

def parse_event(request):
    if request.method!='POST' or '/envelope/' not in request.url:return
    raw=request.post_data or ''
    lines=raw.splitlines()
    for index,line in enumerate(lines[:-1]):
        try:header=json.loads(line)
        except (ValueError,TypeError):continue
        if isinstance(header,dict) and header.get('type')=='event':
            event=json.loads(lines[index+1])
            assert 'CANARY' not in json.dumps(event),'Sensitive canary in event'
            assert len(raw.encode())<=24576,'Payload exceeds cap'
            events.append(event)

with sync_playwright() as pw:
    browser=pw.chromium.launch(executable_path=os.getenv('CHROMIUM_PATH','/usr/bin/chromium'),args=['--no-sandbox'])
    for repeat in range(2):
        context=browser.new_context(viewport={'width':1440,'height':900})
        context.route('**/*',lambda route:route.continue_() if urlsplit(route.request.url).hostname in ('127.0.0.1','localhost') else route.abort())
        context.on('request',parse_event)
        page=context.new_page()
        if repeat==0:
            response=page.goto(BASE+'/panel/auth')
            assert response.status==200
            page.wait_for_function('!!window.PanelTelemetry')
            assert page.locator('[name=phone]').count()==1,'Real Panel login was not rendered'
        page.goto(BASE+'/fixtures/products?token=CANARY_URL')
        page.wait_for_function('!!window.PanelTelemetry')
        page.locator('a[data-ops-action=navigate]').click()
        page.wait_for_function('!!window.PanelTelemetry')
        page.locator('button[data-ops-action=save]').click()
        count=len(events)
        page.evaluate('setTimeout(()=>fixtureUnhandled(),0)')
        page.wait_for_timeout(1200)
        assert len(events)==count+1,'Expected one actual exception delivery'
        context.close()
    context=browser.new_context()
    context.on('request',parse_event)
    page=context.new_page();page.goto(BASE+'/fixtures/products');page.wait_for_function('!!window.PanelTelemetry')
    page.evaluate('fixtureConsole()');page.wait_for_timeout(600)
    page.evaluate('setTimeout(()=>fixtureRejection(),0)');page.wait_for_timeout(600)
    response=page.evaluate("fetch('/api/test-failure?token=CANARY_URL',{method:'POST',headers:{Authorization:'Bearer CANARY_AUTH'},body:'CANARY_BODY'}).then(async r=>({status:r.status,body:await r.text()}))")
    assert response['status']==503 and 'CANARY_BODY' in response['body'],'Business response changed'
    page.wait_for_timeout(1000)
    browser.close()

assert len(events)>=5,'Expected JavaScript, console, promise and HTTP errors'
ids=[event['event_id'] for event in events]
assert all(event['release']=='tfb-panel-local' and event['environment']=='local' for event in events)
assert any(crumb.get('message')=='products' for crumb in events[0].get('breadcrumbs',[]))
assert any(crumb.get('message')=='orders' for crumb in events[0].get('breadcrumbs',[]))
assert any(crumb.get('message')=='save' for crumb in events[0].get('breadcrumbs',[]))
assert {e['tags']['error_kind'] for e in events}>={'javascript','promise','console','http'}
inspection="""
import json
from apps.issue_events.models import IssueEvent
ids=EVENT_IDS
items=list(IssueEvent.objects.select_related('release','issue').filter(event_id__in=ids))
print('EVIDENCE='+json.dumps({'count':len(items),'ids':[e.event_id.hex for e in items],'groups':{e.event_id.hex:e.issue_id for e in items},'contains_canary':'CANARY' in json.dumps([e.data for e in items],default=str),'release_environment':all(e.release and e.release.version=='tfb-panel-local' and e.data.get('environment')=='local' for e in items),'project_ids':list({e.issue.project_id for e in items})},default=str))
""".replace('EVENT_IDS',repr(ids))
for attempt in range(40):
    r=subprocess.run(['docker','compose','exec','-T','glitchtip','python','manage.py','shell'],input=inspection,cwd=OPS,capture_output=True,text=True,check=True)
    result=next(json.loads(line[9:]) for line in r.stdout.splitlines() if line.startswith('EVIDENCE='))
    if result['count']==len(ids):break
    time.sleep(.5)
else:raise AssertionError('Events did not persist in actual GlitchTip')
assert not result['contains_canary'] and result['release_environment']
assert len(result['project_ids'])==1
assert result['groups'][ids[0]]==result['groups'][ids[1]],'Same error did not group'
result['pass']=True
result['real_panel_login']=True
result['privacy_and_breadcrumbs']=True
result['kinds']=sorted({e['tags']['error_kind'] for e in events})
(OUT/'real-integration.json').write_text(json.dumps(result,indent=2))
print(json.dumps(result,indent=2))
