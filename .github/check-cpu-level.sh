#!/bin/bash
# Fails if a binary needs more than a plain x86-64 CPU: by its ISA marker (the
# loader refuses to start it) or by its instructions (it would crash on them;
# only code built with -mneeded is marked).
set -uo pipefail
B=${1:-usr/local/sbin/unspind}
ok=1

note=$(readelf -n "$B" | grep -i 'isa needed' || true)
echo "ISA marker: ${note:-none}"
if grep -qE 'x86-64-v[234]' <<< "$note"; then
  echo "::error::$B is marked as needing more than x86-64"
  ok=0
fi

# x86-64-v2 and up: SSE3/SSSE3/SSE4, POPCNT (v2); AVX, AVX2, BMI, FMA, MOVBE (v3);
# AVX-512 (v4). Every VEX/EVEX instruction starts with "v". tzcnt is left out:
# GCC writes "rep bsf" for plain x86-64, which disassembles as tzcnt.
re='^(v[a-z0-9]+|andn|bextr|blsi|blsmsk|blsr|bzhi|mulx|pdep|pext|rorx|sarx|shlx|shrx|movbe|lzcnt'
re+='|popcnt|crc32|lddqu|movddup|movshdup|movsldup|addsubp[sd]|hadd[ps][sd]|hsub[ps][sd]'
re+='|pshufb|palignr|pabs[bwd]|psign[bwd]|phadd[wd]|phaddsw|phsub[wd]|phsubsw|pmaddubsw|pmulhrsw'
re+='|ptest|pmulld|pmuldq|pinsr[bdq]|pextr[bdq]|pcmpeqq|pcmpgtq|pcmp[ei]str[im]|round[ps][sd]'
re+='|blendv?p[sd]|pblendvb|pblendw|dpp[sd]|insertps|extractps|mpsadbw|phminposuw|packusdw|movntdqa'
re+='|pm(ax|in)(sb|sd|ud|uw)|pmov[sz]x[bwd][wdq]) '
found=$(objdump -d --no-show-raw-insn "$B" | awk -F'\t' -v re="$re" '$2 ~ re {split($2, a, " "); n[a[1]]++} END {for (i in n) print n[i], i}' | sort -rn)
if [ -n "$found" ]; then
  echo "::error::$B uses instructions above x86-64:"
  echo "$found" | head -20
  ok=0
else
  echo "instructions above x86-64: none"
fi

[ $ok = 1 ]
