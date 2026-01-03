async function api(url, data = null) {
  let opt = data ? {
    method: "POST",
    headers: {"Content-Type":"application/json"},
    body: JSON.stringify(data)
  } : {};

  let res = await fetch(url, opt);
  return res.json();
}
