"""Run against a freshly initialized test database, never against production."""
import http.cookiejar
import os
import re
import urllib.error
import urllib.parse
import urllib.request

BASE = os.environ.get('CLUB_TEST_URL', 'http://127.0.0.1:8080/index.php')
class Client:
    def __init__(self):
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def request(self, params=None, data=None):
        url = BASE + ('?' + urllib.parse.urlencode(params) if params else '')
        body = urllib.parse.urlencode(data, doseq=True).encode() if data is not None else None
        try:
            with self.opener.open(url, body, timeout=10) as resp:
                return resp.status, resp.read().decode()
        except urllib.error.HTTPError as exc:
            return exc.code, exc.read().decode()
    def get(self, page='dashboard', club=None):
        status, html = self.request({'page': page, **({'club': club} if club is not None else {})})
        assert status == 200, (page, status, html[:300])
        return html
    def post(self, action, club=None, token=True, expected=200, **data):
        if token:
            # Every authenticated dashboard contains the sign-out CSRF field.
            html = self.get('login' if action == 'login' else 'register' if action == 'register' else 'dashboard')
            data['csrf'] = re.search(r'name="csrf" value="([a-f0-9]+)"', html).group(1)
        data['action'] = action
        if club is not None: data['club'] = club
        status, html = self.request(data=data)
        assert status == expected, (action,status,html[:300])
        return html
    def register(self, sid):
        return self.post('register',student_id=sid,name=sid,email=f'{sid}@example.org',password='TestPass123',confirm_password='TestPass123')
    def login(self, sid):
        return self.post('login',login=sid,password='TestPass123')

def record_id(html, action):
    return re.search(r'name="action" value="'+action+r'"[^>]*>.*?name="id" value="(\d+)"',html,re.S).group(1)

admin, lead, member, outsider = (Client() for _ in range(4))
assert 'Welcome back' in admin.get('login')
assert 'Club dashboard' in admin.login('testadmin')
for client,sid in [(lead,'testlead'),(member,'testmember'),(outsider,'testoutsider')]:
    assert 'Account created' in client.register(sid)
    assert 'Club dashboard' in client.login(sid)
assert 'Request processed successfully' not in outsider.post('add_club',club_name='Forbidden',expected=403)
admin.post('grant_lead',1,student_id='testlead')
assert lead.request({'page':'executives','club':2})[0] == 403
assert 'Add executive' in lead.get('executives',1)
lead.post('add_executive',1,position='Chair',name='Test Chair',start_date='2026-01-01',end_date='2027-01-01')
assert 'Test Chair' in lead.get('executives',1)
assert 'Test Chair' not in admin.get('executives',2)
lead.post('add_executive',1,position='Invalid',name='Invalid dates',start_date='2027-01-01',end_date='2026-01-01')
assert 'Invalid dates' not in lead.get('executives',1)
fields=dict(first_name='Test',middle_name='',last_name='Member',dob='2000-01-01',**{'mobile[]':['01712345678']})
assert 'Application submitted' in member.post('apply',1,**fields)
assert 'Pending' in member.get('apply',1)
assert 'Test Member' in lead.get('registration',1)
app_id=record_id(lead.get('registration',1),'update_registration')
lead.post('update_registration',1,id=app_id,status='Selected')
assert 'Selected' in member.get('apply',1)
lead.post('add_recruit',1,submit_action='draft_recruit',**dict(fields,last_name='Draft'))
assert 'Session drafts (1)' in lead.get('recruitment',1)
lead.post('save_drafts',1)
assert 'Test Draft' in lead.get('recruitment',1)
lead.post('add_membership',1,student_id='testmember',plan='Yearly')
assert '1,000' in lead.get('membership',1)
member_id=record_id(lead.get('membership',1),'update_membership')
lead.post('update_membership',1,id=member_id,plan='Half Yearly')
assert '500' in lead.get('membership',1)
lead.post('update_activity',1,id=member_id,activity='Moderate')
assert 'value="Moderate" selected' in lead.get('records',1)
assert outsider.request({'page':'tasks','club':1})[0]==403
member.post('add_task',1,name='My test task',status='pending')
assert 'My test task' in member.get('tasks',1)
assert 'My test task' not in lead.get('tasks',1)
task_id=record_id(member.get('tasks',1),'update_task')
member.post('update_task',1,id=task_id,status='completed')
assert 'value="completed" selected' in member.get('tasks',1)
lead.post('add_event',1,name='Future test event',event_date='2099-01-01')
event_id=record_id(member.get('events',1),'join_event')
member.post('join_event',1,id=event_id)
assert 'You are registered' in member.get('events',1)
assert 'already exists' in member.post('join_event',1,id=event_id)
assert 'not found' in admin.post('delete_event',2,id=event_id)
assert 'Future test event' in member.get('events',1)
member.post('leave_event',1,id=event_id)
assert 'You are registered' not in member.get('events',1)
assert member.post('add_task',1,token=False,expected=403,name='CSRF test',status='pending')
admin.post('revoke_lead',1,id=record_id(admin.get('manage',1),'revoke_lead'))
assert lead.request({'page':'executives','club':1})[0]==403
member.post('logout')
assert 'Welcome back' in member.get('dashboard')
print('HTTP integration checks passed.')
