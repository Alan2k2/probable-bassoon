"""Exercise a running CMS against an expendable test database."""
import html
import http.cookiejar
import json
import os
import re
import urllib.error
import urllib.parse
import urllib.request
import uuid


class StayOnPage(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


origin = os.environ["CMS_TEST_URL"].rstrip("/")
client = urllib.request.build_opener(
    StayOnPage(), urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
)


def request(path, status=200, fields=None):
    encoded = None if fields is None else urllib.parse.urlencode(fields).encode()
    try:
        result = client.open(origin + path, data=encoded, timeout=10)
    except urllib.error.HTTPError as response:
        result = response
    with result:
        assert result.code == status, f"{path}: expected {status}, got {result.code}"
        return result.read().decode(), result.headers


def token(body):
    return re.search(r'name="csrf" value="([0-9a-f]{64})"', body)[1]


request("/healthz")
_, headers = request("/admin", 303)
login, login_headers = request("/admin/login")
assert "HttpOnly" in headers["Set-Cookie"]
assert "SameSite=Lax" in headers["Set-Cookie"]
assert "frame-ancestors 'none'" in login_headers["Content-Security-Policy"]
request("/admin/login", 403, {})
credentials = {
    "email": os.environ["CMS_TEST_EMAIL"],
    "password": os.environ["CMS_TEST_PASSWORD"],
    "csrf": token(login),
}
request("/admin/login", 401, {**credentials, "password": "incorrect"})
_, signed_in = request("/admin/login", 303, credentials)
assert signed_in["Set-Cookie"] != headers["Set-Cookie"]
editor, _ = request("/admin/edit")
slug = "smoke-" + uuid.uuid4().hex
body = "<script>alert(1)</script>"
fields = {"csrf": token(editor), "slug": slug, "title": "Smoke test", "body": body}
_, created = request("/admin/edit", 303, fields)
edit_path = created["Location"]
request("/api/pages/" + slug, 404)
request("/p/" + slug, 404)
request("/admin/edit", 409, fields)
request(edit_path, 403, {**fields, "csrf": "invalid", "published": "1"})
request(edit_path, 303, {**fields, "published": "1"})
data, headers = request("/api/pages/" + slug)
assert json.loads(data)["body"] == body
assert headers["Access-Control-Allow-Origin"] == "*"
page, _ = request("/p/" + slug)
assert html.escape(body) in page and body not in page
request(edit_path, 303, fields)
request("/api/pages/" + slug, 404)
request("/admin/logout", 303, {"csrf": fields["csrf"]})
request("/admin/edit", 303)
print("CMS smoke checks passed.")
