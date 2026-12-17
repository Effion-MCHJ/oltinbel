import { resolve, isAbsolute } from 'node:path';
export function databaseUrl(value='file:./data/resort.db') {
  if(!value.startsWith('file:'))return value;
  const filename=value.slice(5);
  if(isAbsolute(filename))return value;
  return 'file:'+resolve(filename).replaceAll('\\','/');
}
