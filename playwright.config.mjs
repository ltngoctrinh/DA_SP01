import {defineConfig} from '@playwright/test';
export default defineConfig({testDir:'tests',testMatch:'**/*.mjs',workers:1,retries:0,reporter:[['list'],['html',{open:'never'}],['json',{outputFile:'evidence/playwright.json'}]],use:{baseURL:process.env.BASE_URL||'http://127.0.0.1:8080',screenshot:'on',trace:'retain-on-failure'}});
