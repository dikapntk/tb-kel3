import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  stages: [
    { duration: '1m', target: 1 },
    { duration: '1m', target: 25 },
    { duration: '1m', target: 50 },
    { duration: '1m', target: 100 },
  ],
};

export default function () {
  const res = http.get('http://localhost:8080/');
  check(res, { 'status 200': (r) => r.status === 200 });
  sleep(1);
}
