(() => {
    'use strict';

    if (window.NNChessPieces?.version === '20260804-reference-sprite-1') return;

    const SPRITE = "data:image/webp;base64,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[... ELLIPSIZATION ...]ROFdTZs6ANwgLbo+pqq9y5iVbL8dkwdtXYiylaEJq8wbKgDltJaO/DXz2DQTZxlJ8ASKE8ut66lM2RCv30uqCex10GmDwTvjLKVDtMijx3/X1awHBxKs5GaPcayXMXYkP0DcERFSNR2D+jFGkZ4nHa0qr3fSe60utB9ID8cs/SEn8KBjQt/CzIGDeMdNVQwR4w9RLO2iiVY9GiGoKztrpfKaNqqwAGgJXNfC52kOOJnpLkG2R2NrSR9mKQ/ExoVFf6oMVQTrLCtNvo2IeSo/4pPL+RcVvBGSn60WPNCdZNfyNB3IImv1H2xv5cGG3CrbOOvnWQQZ83Z1GBzZfBG35I8jPDf5rzVW3BpdMVzg1Nnq1XFkSLqu87n9cMLh+Zozx2JigEMsKOvS7DJkaCxrqs/bMqf4mIDf7dcDR0GmDDKQ3ixQVOAu5ZoK1tL87ypq7Py8V/6b5InIJ5cDmws3fXYe0eDV40PUMIRuBv8Enm2nrVt1RzKrWruB4qmBNj3AwJtCVDX9q8NKMybgYr85qVCWRXsr9IsHykWd6kiCQqcifCdJCyftdb8lhjiNRN2COfNQgK7MPxd1tvbbpVYcKiiQMhPGwhfL/XqsfIv3J/6Kw0mCMBsJ89TBiWp4Mkw5NYk5yNJeF9Mx/T1hZ6w1u41cw4WKzB0hOjRYAtvhuFoQ7Qy9zMCh4nV+ChhbMxA3uDnHcVHD4C4vJntAa81eEt8fPQWJUE3uCbbQkh3vWYbG9oiK1qVf/bkYMmZg0dm+rQxONgC9/THgDFP7muA2YfHjUvAn1hmI/s3m9ixGOCk38Stsz8fFYHdRT2sM9oMp7x/AnXCn2YMnr+CbDBIM/6kfhSLWCu4XUD8aRmK+VtPAn/S4Ulw67OBq/iZqgT3wF/p2D3AA3fTrEStxLK4BRPbxvEAveDQ1w/llmhM/8gq8oh3BJid+l7phCvBAt4qfS5p1uDpdh+E48Unes3FqMCezZCx5D67SDZXyTd7+0nCPXVn6PNvNf+3MjfP49A33cDJhvaHTQNwTXE5SZ+B2kvEfqEsGjG05Mu0uTAC1HGHE4B9CILmivDHvK3WG+uWTHhNub9bYjkh19leDFXc7zswFyZgrO/wwN8EzYs3hht4TmT9fvVmqm2D55VfFZ8/nD+fVJUqJiIpKH6mB8I/Pgj1FjCykF0yC9TxvUuUepMW/FXwF/+cB3B0Xqfr2qCpy1IM86D8Ix3F3CeMB8dT57MSv7mQCNu3lTWYZYsv0tknzEugdlbsNSNIUFUNn9lkBJieLsHqSmETm73htmxOSioTUUtksLsDtXt30YnBtxlEFgYR6GwDG6lzpclMyP9GZnghXFIUECPOHZeQeL6Kjg+HiFkPkiDbTvlE44JNGunjaPNF/e9qI82WRy4FiYRwc60y9YN7HF87S6IzbQ9sfMOrWPxAflqhdXJDN9jeFWfmDVjs6p2AhxvEFm+B8klXl4Yvy8/0mx8hX+BPVMHpD7o6KWPEbPGmK9/66iPWROg0UKjfz6DHjDPgQcnTw+K3d0KrhwzKb+/vzvkKIhblYfWF/U3jzLsJ/Zkkj3a89VVMuU+Jvp0u8ZckIPF8NqmS/kS8FmjJd4S/lzZBiIQB/gL5rBcGGNsqaTOpwqW8TXh6bL+Z9XpF0AQR5GpdVhdkA/mqQlY3+6rr43mVbrE7vllKlsg4xhaWydKSuKGhmjuM4WnrMbS9j6iRVLwPAntbYTToFcWLYLF5WGTHLv8DTPNS/ZoTa21o0ndCaJEed1x1g9bXyjtZr5iPf9zbLhZy0dEhlS3vupwT7Nq1R8HnqQ/SliDj9ma1abJi3D0nsbPv5rxwNMTm+xk/mqrTymCvy9B3FR/wg0E/b16T+PRvxcH0gBVdvL+CjhL2EkrxRX7PJ6NwMS0gI1woC8Q4ZnblL1FWQlfV/gmpeh9ZHIHkl4HAy6PQJcx/JU8IW8iY+bxV3NRdr+cRKy9r0kKl1g1d8Rx2bcO7rywwta24nkvUa+mtq0/pa7bYr5MaC+TJuxKuXX/A0AyEXOnYSPlOHQMUQ85vJE+FLBHV17fNFGlCfZ3Nfrw1CLfnM1GzO+YokmFglvoEy41Fc+3g1UhGNHsXZKNRrTgiDmrhOcw9c+cloHlRS6JO4bND34rGCD+7LJQSMZWMClnEPVimJqqX4/R2qUBDuu6KtgQM7PBKb2X/7680QnTGByUdc+FnPg+1OFl5e3D8eWL66QVzrLM/bjjAOvmGwGzX3dkVPQ/C8LRLulRfRaFdl45/QSQoI16HFUTY/Ktr6/PnD3C8+Cmdu7rTEgYeYZXhMz/mKtnz09INf5h/L/mzZTuXvEnqv2ZPSTsdfZ9EjhQBDKE0+4LNm/pxXL4kNwlh18yb5MEGi/oKbcpguZ+rEt2+VlTx/hZpc1L9rQ2O/+HzYFfLq+p2pDlS7v+WJhPXBM1fwrcLpPvN4I25ao7F9mAN/nh1AjC6kU5FDU/jxdzTdyejUqg1lUTQ7f5VfcOF9w9v58PwC767ka3j6Ra/jhGuj7Gd9H4IOG5kMCft53v4TXKSi2D1/tzvV57+i6lP/fAz1H8DlFyWTy/c+1Q9WPdcKP+rGCMbkItzAloDzvnANggN6LGPaGsopBCUwCO04u1+W7EkOcZ7OM2EQAjQXzxqCmS4ySqnDHkqiu5q5NhxDFhuzvVKWzDFgB7zaUapRDbFM13TrCve+8fgR48kLmR6JCkZ+EHGiN+DKTSKDQWuOtbR43b7NdtltAsEiVJT4WZ7kCXUJXiZ2Zivna1OiHt83IT+soOGfJ7Z5OEuiXbnxhgwV3/7BkCJdxkjFPqgOjOY+zQd8DjNf9QyXh8l1RSk/e8qCp3y87CLZz5bcqlrW8KOQWyHwON7SXR2rIqfkS9A//h6Pb/DrQKZe1/26/x1Gye5Eu7m48L1yqnazNf2qMPfRZkm/V/4i5IQa5I/qDEfEDX7EuvId5L31xuy8YMS/eDgwufDlv7SNlHJsVRD01ilCRZwDvTgN6JX+41l7rtWoMvFuZkyYC6ksbngdvf5QHZin7q1uAIuJ40P4sbDYdHfu5eaaFnml9BqJjGW5HJxfC9/IL/0elzh2fpgyYcEon9FyII2VXWTBg5euRk/xjO6ftIjvY7uVdn+h5CkwThwE75fCEs81g2IHwQjkcHj3ZUMbaEhrRheLy18C3nLB+6PJXHtRDbrczFr5t2c/HO+RpE/X7iZjQsm+bfwdsj5bw3VqWlBl3laoDs9z3+9eKCm/HrG7Snd2FokyOfkr/9VG7BcIrvz19+GztWR++C4RL+CjCxm/KOGcgeDNIi+XULwe0TJiPbA38XmjK2gXT+Lwx65cnygXm5y0nc+OYIPlYEZ/lDPxB6EWio2vYqy/9oW7i6cFdiyImB4+Qlxx47tC7DdBg4jbeOIx0uQzZiZ4f64LQ1vFzT2ojUo8mIFdeU4W2Y6IOvCEoS/BIe/v3AULY7/GMWNAW/i53N6QhXD6RV8nKHvbfxgFPgYLr3/cDfqvgqV+g1NnBDWlYo6uy27fcuN3DMalAGcTBgHrr+kzg6f1mgRJWX3PHB21Q7Ha6SOxvxET6tp4X3qAfd8zWjUj9q0wKKlcQq+0wdhzqZmpS6hSuF5OQtxAfla8HdsdwhmfhW5Iys0FrJxbW+/NsALnqX+sJYGcqqzGtZ7iCxGvU+O5dU/JWyqjco+1p4szZmq0Hv7CyEHfOXLXdctwdnQVeIQvj7t7KWs07p+oY78eFcLnmX4k+aIQxmpD7O9frs45qQ7BzHzy94uc+KhbRcY3zud0/q2GWKu8sRn7T7PPvE6K9c5PhP2s9/fuJVh6wOvKc3KbT8m9NyNWw7C3sA7hZzU/72EcLjc5TP0n5wNhj/axSQbkiOR+d43L0bPv4LD5M5PzZ/g33XKrGzWGlUUdhtmS0psv9IKad4bF9+N7bY6f66zTFxM02P5oa6m9OcK5zJWTTM9sJQqSW5kyO3j1m1+Lflm9dqh/xkhg+b4wMmzPbcJOuvDHEElDtBIf8b4xNydT61EGx1cy/YrzX7jyEhdz79/OHs58ao+7z/fEg5bPbyHh5hkkf7nXBNjpWWxHT0I/atUJhaFrjE8eABmYZzLT0Q/pnAsAd3zZTAFGPHAY2gSy4onQFQUBAiIzscsOU3Y7tO4UUN8bveEYg3P1XNB+bxJ8vKmiRHR2YF2eGJtCXviRa8wxySElZK5OwgWi3qMSzLd2q9A5zjIaLfWmP/qjTq2K9FuCqR5wvUYRM8hC6MvX4OhT6PG+5+0Q9CpD+dStn1kTqIJ6NztiApD5EmQfTOFFya7AQhQ14/wR/MWk5bCF2hxRpuNjY5K+HvhNwOTKsbfM/cqMI5Vzf0ObhkUnkz0ewOuqqoyR+XTo/sWlsE8qoC8s6yDH6aFbFaSdHr3oySNZo0KdxrVj+ORH5dfAnx4ifvkCp5nFEc/IUVn0Vf2dKQmPBAWLYo6z4DyFJnM/8m5jBgflsW3pBT7kvCuTg/pxpB/Gw+SHXip5nSbBZ+W/mwDoZmr6uSD/fZKVuOC05mO0n43ZLmL/rIa41MqUQlnsXFlXBPX5SGcHfMVkzvR4hx0aEK7s8N8RftpiKxfht7WhLs/W3+SuBLnM0f3Ga8PpnhK/6HFerTfxxyDD6RmRFbjHKmYNrVeTE3Bb7/MI6/Df+ghKjyxkDHdhKL+vgZc1BE4KSZhT3sUdr7Gl/5Euw+lmJBJGZqWZ2as/2pEPwCZ69CsCYVix8aNbcADob/mV5W+jgRC8AGxZ+Bw6wLl4YXP3YuJWc0V/jEGyQsp9jHZG/A9YjXUnTxkpF3IG+3+B/qRbJx2dJX8Yfq+eeCz4+Fp70PJQPNpoEqnz6wUZ7zOlU1PUMdZ8K+3vfFHq70YSmsM4Q7y59X1hCiXY7VGKbsIl0lMVFgMJdLKL6CYTciy4zq+d7n74SrKfemr/kGd/dHk8XjdzkQdoWnpNmh34xQqkk6BO3KN5w8ja8LkFgI5a/TQEbPWf9iLxdvLn6j1BzcWUIVZj/wvOxhtPfo4o1s74L3lXmZTsJQ+xh8cmOSVeoYsUqGsjwGbSswzyjnmKjveP4UdEvw3qjLIxTeuaicNZPjV8SSu+ABl7yhX86WV33mvr9W9qowDyt1SktHoQCPkS78f/0TG0d/8U+ZHGdk49FStTcKQzH2HnZrlgY3eM94HTgdsfU3Ojraix13+YhN87vMS/wsmXF8pT+8fcWh02uKSrrwBTOf34frybOVNIVdlRyfxPb2a7PX2PbS5X1pYV2nySf8gsTHSc50pBR3cqmbiGNDaKM2n2eEzqxyQctvxf8/KAipXmQJE7RrLUFSJ/3KZ/ErkS7q73C83XRq3pMHTb2V8dxX+Maa8zQf8NE8JKzNfH5w1Cu4v4ca/DKNdyBB/e/JmyzbZPaC2jTJ1U7SZSCry8TIi+7s98TCWIgm7+WqR7uZ+Pb7Pj44/5WAIr8yWDMCfBT6dIgMWZqFu5/7n0jycZSwL/WdOfcFnEBp2nnOYAWElO6UuOCx7Bo8HrEf3YK4OPvE8kghp7K1w/I2f5cUUm6QXUz7nIWezKnG1R7z1WmCpzLUn3Yb90nHWsFG6x42xNFAgvRnt2pncGw73rvXGF6VxY5H7naE+ee4Ge3pk4w3j4XPhMw9YD22ICr5iFI3d4HFuqKqXoJE65sJoCEHljYyrOYmSFlSf4Hf/6Duf1KR7XRqv5dBHFvRytz48FDf/B6BJVC/+PJVULi8thwEil7Cgd51vNu4YLQc0ly5/TtY7i+wlX3OZdNHHzfzwcDixebt6cbtizZ/wX0bT/ZDtgwQ+YAd5q+uE2vrVlsMDtLo0AX8wqXH4FSWU1ViTjHVT51w5z/U3E/27hBzxs5nQePDMph49Od3AjJOP3tUj+niq/vL4GNLpvcXfyvnzEYnktjdScb46JX0KEzWQtnn9gLxvFRnxC+DOc2e8bbtFO7DSIBe4Cqfh3QhdT92Wwg06psdPjhzi9hFU6V3FjgKUr8cCgMvHyTbRdKrcA7X55Z5/sON0p3VeZecf+EWFpQfncB8p70bR8n0DH4kxVZl/l4OpBkhavcDWoh/EQt2v3w/sFHmXznrvaUTNTWM7UfxpLsbS/EEr4/Fx5Xj1D6tlEBAt5HFWLBDxKB7RfK6FH/d1ALs/0b+ZWVqbKOXzMZ0k69XJYTw1Lc3/yAs2bgRZx5o1iyu62N3z03Za7dSyNw8MlVUHnLcrhO32PyOGU2ybhknnA/dg8q3Jb4jXIuTXxZYNd6y1kwYuS1Jf3OPBT4vVf+fbfY7i6Ca6xa+G/R1pNmLBx+c7SFu3dmE/7nbAwIklKxJSkSvYKHJl0t0EvXK0Xnwt99inD0Bg2kD7kJ6bHg3/M+4TcYppKCBg8uEHiJfSl0MPRzoGq3Ws2aBNb9pz0wBkHW5paTtx4tZ+qw2F5Szt+J9znDa3S21EXNndXIlNqDY5ky28VGMcaaVO4BO9OlkEgIJqUDmrgJhpWYMsbcdpXyDGGMoCF9Aqb1uyqo+LWm2gOZ8DRm+bz8Kzl/fdwySj6zsY1+U49zuHFYicORivlKkPviidPh22GRsLn3/G7cSWKqhi5LCnHQMdqbkAkBdK8m+VuI/Rz1wPhZKNOq6eEOOySLbPcHvx/x/POCDFU/WXTkgh907Zdue0M3XuI7gGw3v9J2STnigBp2ZMwNlcs9q8K/OZiv0nqr0diDFTp305gV5PUAfyzyUzz7rnhuKFFvUPJC/Q3di4xWwTMIj3YB1OruNG4aVeI9qsOmmZcPlO352R/a8VoP5+5JRxyNwK/97p63oJu5VWt6KXxMuciNhtf9A5oS2NSaSXyXZRVmKR8q3yXTvk/uBR+LBt9/i23ylmajYf3pcir0kUEa1EoLe16wXFwvT/2/k/7lbEe2iNYgRvrcdelZnjLANYAB/B84Bk2m/dHF3n7FPswZZk0IPBNKytVptExgthp++pNexTsFH1pUIu+9lPu6AKIV6/RpP39uC8TW2CZjDtpk7dyYp+o1uCGWVhOqFnMNbFlb5VncUkw2xLwmObbd+0fyAW1lHJLyTj+hRgnS6W7AkjQq3tLwc6JG3Ka76R0RHjlxv4t6IZ9R2/10lZfbM/9NTvJypn+GFYykBs0HAlcfab1Gp7OA9y80edycrqsmaCj+SAvt+VUr/BGyOk3b31eabJ44EUsMzPUjGys/ZPKwPnWkdyaeLapD40RTjDrob95QAnfr6ZVuy+GIsXpfA+jF/OQwtgcbJnDFeIiuPwECBRXGn+ESHlchuBspDBC53oL2eIf73CP9uxG18h2LWa9nQuxrWnK2WBUC91mEbf/YeY1/F7zNoP2/R0/VX7s3NXeHa2Ox9BDT4IEriLYQT+7XYQYZHyNXCMj9JKibmUpdNihV1h58huFaWuM8XyCG6LGktpncN7YRRQgyK06OQTXlbDBFBY51Y7AtsVkehhz21LZpx0CgeGzqaNaPSeIMT+MdW8XARosq9+6z0AY9e0WYpp8cShWS3yOUSEJPTBQ6Wbqs4vUTyncJNvMWkvdKttjPnxmhVIxMR+3U9Jr4vdNRj8ivsZkWotg+bTpT7NmM9/g7h5UR/RDgOgLF63jr9go8K5OQw4c0CqpKvylikP/r+MAqzaefZtnwGMmricTv7rnbpKLl9d9lfYjuLH/mhJ75kwGc4Wsx19zHRuNrH0c8/eyb/N84PDEzaiT1CGG/NudCCCtTiydmTjFZe5+0tc3OpnfeyVvUhI3C6uaTMS4FX38z0lKdDV2q+6curl7cE9K2GfiNtmxi2JOo5BYJogmLm3vINSbTS2suilAoJpokkoqETohTI0D0AT1xM6TXvI90StSE7gu5li16U2p+KFWrLYt0P1XPL4tSBKgGfdFqq+eeIfoz20UrGyBY2MoCD2eCPiSAORqEU6ax1aJe0kYG4BlevEORI/GqvL4xW8k+OAx1uqnt8XjwDRUMXgnFuHKV6rtcHD7+lzMNtq2hRQUL4Ru67MCPB5sRcE8fzQelIiqO15N7gnDh5QR24Ooj9i/10VW4WsXJwshgjaH5p4aa7iD4VIGTFcFtt6vGgMBICVJD5doQ8G4Y7wTPfPYs2TnfKFUQ+dM/q0Rw1rM9qliWBMLcONYjG7+Caw81a5bh2OlQCFSSsgF3zpH+09w/QE6dgwEF2qBNLFZd6pe0chvxBZU3Qvm97sY5t4BlhUyqrOb8yQwPNIKvD+8fvz+b4NU4wjPJMTwFggMyL2d7yHswTZek31hGZnbkbmqeszWDUHI6aI8B7lCPAnhgEbfTxqz1lJZJccvjetIFzvrIZCZLJzE4LKhbf5annAUdh2lTwEM7xmdvg/k5nkhHag4ugqs73vtrfVfDYVcnBvRxPo/aEl453k/0Pzr1Nk6zwJTo0BgoiNd1ZemY9KkcYbqpBy1CTmSOUoOLGkiqxZYsXPjWjCTp9OYfC+8CcEfGEKryJVIlCqbpniKPJmJx/nV/dMfhaFFx07vhNBitVR/3Ua/nUpuvYWLWXQOEAlgXr/Ra/h5yUqjQum0MRXGTVZM8hLr5BrPS0rbvtFZLiv4HkQGO+Hbh8WfH9WOy6N80ilbE0pjFXtZLYBFtw8OSb9llWlcUC+ePJvHL2fCiEDGiuy4i/668XxcHwLAsMF8Zsf7vXUCoSNIVYRzq8rkHYcFXNDXJ3IXVVCGUYLErbGJCsug984uuLTPxcNty45HmYakvnEVMwyy+oyzlVTuBLUYXnetZC1q5GzVz1iOMIGpHxyVbByGFiC4eHvElzCdzFwIAJaOGvJg0Q0KQ1MdbegA3qLw4ZEK23vfRPOwIRQPghCLrJ5RYDnILdLTqxRRyhyK8VEH2vvtQKw9+i+Ak1MJM6JN6iuB5/60cwQIek3+HHoK0WRQtLiw8IL4GZ5+GS81R5LUzbowHEkuA71LsL2/Aeiv9rpK3VOgvmN3TpHsuWoiDl3x2xhL+gPWQ4ak/BSDGowhdkhz7Ah78JHc173zyzPBf+1celCxpPoSECJXOp1s/ZYcAvieOnqR2FpDtQ4ilKSRaU0h6KFkNaW6mS3TxPd75h/SmURRep0Wt6RDRFpZre20Hm2pOvtJ8OGdGGs2Dnhyquy6SkOQ42p9iJItdriv57+Ysk6wi+L6xYGD+jnDW16g2JIcZnFXrTUoYx0EvTsQftmqR0syMAf6ZW4jBxntzAZQ4/A65POfQ6pKmWj2zT9lgmAVANuZmikIif55EbuXncLc03rGea+fAh0A7MuuZAQ6maw3oCVwk8mObTMenpqSgsRFifgvRy4Df4sUyUcL0WCoI99vNxitFfL9w8ITe4oqocTWxofnLADObB45EJrmqp7413OFTIihrpw19lJLiQFC4dz9u0iFCpMzUCcKPXNMAQZRV/cf273TyFNqJjwxU3lEwhtx1+NveYyzw6n1U43aYFPfMfML6CEXqLORPcxti2JxK6eSfMEAta+BcYox10H77nr2vqlIs1aF6X36vOVbpSKQRgcCJ+fTVNIcAD9wiQQJxV59LX8Mywe0h6KHm1vK4tZU8FHhf+JSupev5w2uS1RoWh00/YYepbEiBqHXB35GH3T7BlZJarmbil+8/dzIXmvORq33DYCUsjHx/bPoqFi7odl/0ebBur7/4fEgdHSHt4haq+CieS+OrGxyJiK43nbFhPF+YODvbWxHneetLBsEYSggIOUHJ0RWvIyGjMjIOutLsE4EG0cT1SliZIN438ppVT7lTF8d9KLkMD0niCeGWbKp9RxGxNMru2RRcMQ8YMCEVnLCbnWUHKbHvzIfuJjA5yfeWZWy2a7v4XXQks+dKCV9Zd2TgH5dNtBpWlAwY+QhL/mBbEiRswuzNxvQ4oT/CDPKCxXM4yTbEl/6yakQjTf8u1PGKKitcJtZHLV6Yzh8UNV//R5dqUTw5Gu1fe3MbO/+wQQDxB7+gmo6DZXaTvn0ITqM3fEvDl5olhBFz/+kQb2pyTHpFdDc4sCfsfT/uyxhZsx1kNAZf5wne71DvCg+yRN/gvToAIVPy/zix2cwvHUP4stGbN9DYTRDpg6IU+tg8bteTBoA7gnVTOWz3gyLmD0YrbPhITLdGV/Q6uBhqJA31uTb26TKaEkmroqdFmOgsKQaqFRexFhxZkC0b78A2XIl55f/WnWKu2bncphJyQHm6gdTDXF8Pue6WHIMZPkB5weNwiBCcltFCmPLZIo0ZVwTpXCCVsgEX1Zj40Lqghx/bk/YghxLP0SuXDoz6f2M29wvkKzUyEQNTnFkJKpTH964H/i38hwfLSkIu/putPSpTZQGwwBsV4C6YcqI66cHx7QSkFivm4sBq1yAwvBae0NqqdWunLV9rhhh//lANj71ltPQb3G+JDE/Gwcg1kbn97Komv/2xtWntwPVrs6vPu0Y6R0FnHYQ3Q2y+MnTgJQXMSD5WgUscqSEKRsQXFB8cRARKY4A65Tn3XE5PwwEhg5k74ll8UI9KJbD6sewUzjCX3LWs7311YbDVysFDewdYUfAcOYYFutqx+/Up1tG/JiDb2F//8PNjfMUJETLkskKWlinaiPCUBmFGNfHoNKVN2IeFEe1i/XZSnjw14Xy8LjwqQoiFwJ/tsx5mvX4e4Qrdiua5Apt0vJ5Vuc/tnyKx330LQZK8BqH9R/ysFBULPSRuPu3A2qrd/a6MjRZsKDPKdFRjhoxSdHnP4hTBwJmrvd43ZEZiMPo5OzZnpOHOjEnrGPOvrzBWy5Ux/BtrUv5q9MO4BKsC4FAimQWSgK+g/HhvOJxmH6TefPDuxklsNnUQXWuHhyQlaNy/PqE9NL/TBSUMhx6EGegRqmzGGDkIgjeZr7prkH/dxC1m0MviFGrSt4GlfYR74Hw3C6FeNZ4Ll9qWG9/ngfDmchJxTlrm5pps0YQgNT7gx7i9FzFtCKnSFIugtrdJYdhx/NYB06AKQR1GsuOotDGrK8J4ETKMMoS1o165uMtaqxCXDPoJbpPgoq9sa/Dqz8IHDW9wGtqTbKlCp1pzHDMuJdvBP+9J8O2DLh04YDWbzSnp8DuGkFHZKKDX8ss2ZY2LIwlE0GiKpJZaJtiDO3PcH1B1pgoH3MD6EBL6kRzYO4L9hYYRsu5FkWD+BsjJ8URqaYUo2LFwKCNSk8V2tr9LumMks+Oe3o4ke66G4w32QR+u8tJe0WT/z7DTr2hvIpd00XMc7HZT2fkrA7TWOWKuXds9q37fZuiYQHrkrc1nphP7yZv7JShYeSlirdwhAL0QPvJGuM3sz0Err31hwgdzHIRx/UfaN4KMDMA+0UBLvlxuFdl5ZFlgbjTLMfEZ/4rhFDSDx0BhwpnIABrk+YCROJ+1HsmrTc5JD0+0Lpbd/4c9H1aPrRoTHahx3+X65HBUaJZZqs6pgej5NNTeNphFFtZoXDpWws0T/lwgRZnwN1XXYSWyMXLiPIOmAgVPUFYh6CczhZyKxmvphL1yIm1yLdX+if4g8mRumwsOju7NGrIGfp67LWDNKlrA7J9naDmNgkc7VY+D5+x8TOm86uCpPJu69ztxebtGkwbTs56lX5aHT0L6Phjrz3z8cZp8yuJBMwf0RBGdyXejSmJ/R40K2P0DUrKW58svO1q+/cr2UOdzNvqaj0gjMDhBRWwLxv5RAFxZKlpvVFQuQXVZ8IB+7j1Kidd/JvZ3pC3xXW2EB00RR2We1JAYeq8L+0jALdm7Hdq8UT/VJroZeSf4lcMM0AOIyXHS5kVtdA/a0bn2SxWMrrJMNx2+5hzZBjq58DarLAAbUgIPwefGlGPxA8alUtQACQDejlD8HHc0/V+WFuPVEzETtGR0bdbKb5Aw8A3WDJ5pjIRP4thE3w6/kgNHasid8+iuEGAYm3hcpIxVLvQ2Yg00bXtHJwHEQLBsJ9AoPg5QutOhHq3s1rgbem5sEpKuUF1+rYHLoqswnA0GulWmjg5IxfRW6JovGyLPvJU2+s9aFX9nX/h3Ibl6zB8flrRaE0YIrhsmMnUtb7ZfgL+NeN6UKVkKHGCDVfDis+XMINzi3ouGsyXwiFEPrqdl2Avpah+MTyLQ1G/M4RAPgYBQ7U2GItZH3DTFmf1TsVPXS2US9ODoQYNr2q2kVTVNsiI6ztkGEzilC9qNGuxiyGEJPC5aNZI8yHxfe1/gAYBZSDJQKmUFx5lhrsAwcPPHW9nb6Zz+zUEAHwkrJHybRCCheN59ljj0YjVKjCnwIrEM6VvN64Pq4gXJ2B8S9PqhQTpHBgpE/hFULrkzcqSMLzcL86tef1gSrGXQtNCFUaVgA2HbJ9xwfpGIM7xKLpcrKwex8XoqJRvDswyDJ42KpOnf1Hk7VQe9m725Cwp7qfj2vDua/Ak3WukoFAfJLMAXoAtfb5Nr6UYq9yrF0RwG1eP6UjLCSZAxl4JMgJijnthCoN3v48f8SwyY0+cJS/3v/VdTXAAAA";
    const POSITIONS = Object.freeze({"wp":[0,0],"wn":[1,0],"wb":[2,0],"wr":[3,0],"wq":[4,0],"wk":[5,0],"bp":[0,1],"bn":[1,1],"bb":[2,1],"br":[3,1],"bq":[4,1],"bk":[5,1]});
    const PREMIUM_THEMES = new Set(['current-default', 'royal-wooden-3d', 'modern-glass-3d']);
    const GLYPHS = Object.freeze({
        wp:'♙', wn:'♘', wb:'♗', wr:'♖', wq:'♕', wk:'♔',
        bp:'♟', bn:'♞', bb:'♝', br:'♜', bq:'♛', bk:'♚'
    });
    const PIECE_NAMES = Object.freeze({p:'pawn',n:'knight',b:'bishop',r:'rook',q:'queen',k:'king'});

    function currentTheme() {
        return String(document.body?.dataset.boardTheme || 'current-default').trim() || 'current-default';
    }

    function pieceKey(piece) {
        if (piece && typeof piece === 'object') {
            const color = String(piece.color || '').toLowerCase() === 'w' ? 'w' : 'b';
            const type = String(piece.type || '').toLowerCase();
            return /^[prnbqk]$/.test(type) ? color + type : '';
        }
        const token = String(piece || '');
        if (!/^[prnbqkPRNBQK]$/.test(token)) return '';
        return (token === token.toUpperCase() ? 'w' : 'b') + token.toLowerCase();
    }

    function isPremiumTheme(theme = '') {
        return PREMIUM_THEMES.has(String(theme || currentTheme()));
    }

    function create(piece, options = {}) {
        const key = pieceKey(piece);
        if (!key) return document.createTextNode('');

        const theme = String(options.theme || currentTheme());
        const color = key[0] === 'w' ? 'white' : 'black';
        const type = key[1];
        const captured = Boolean(options.captured);
        const extraClass = String(options.extraClass || '').trim();

        if (isPremiumTheme(theme)) {
            const [column, row] = POSITIONS[key];
            const visual = document.createElement('span');
            visual.className = [
                captured ? 'captured-piece-image' : 'piece-image',
                color,
                `piece-${type}`,
                extraClass
            ].filter(Boolean).join(' ');
            visual.dataset.pieceKey = key;
            visual.dataset.pieceAsset = 'approved-reference-sprite';
            visual.dataset.pieceTheme = theme;
            visual.setAttribute('role', 'img');
            visual.setAttribute('aria-label', `${color === 'white' ? 'White' : 'Black'} ${PIECE_NAMES[type]}`);
            visual.style.display = 'block';
            visual.style.pointerEvents = 'none';
            visual.style.backgroundImage = `url("${SPRITE}")`;
            visual.style.backgroundRepeat = 'no-repeat';
            visual.style.backgroundSize = '600% 200%';
            visual.style.backgroundPosition = `${column * 20}% ${row * 100}%`;
            visual.style.backgroundOrigin = 'content-box';
            visual.style.backgroundClip = 'content-box';
            if (captured) {
                visual.style.width = '1.15em';
                visual.style.height = '1.4em';
                visual.style.flex = '0 0 auto';
            } else {
                visual.style.width = '100%';
                visual.style.height = '100%';
            }
            return visual;
        }

        const glyph = document.createElement('span');
        glyph.textContent = GLYPHS[key];
        glyph.className = [
            captured ? 'captured-piece-glyph' : 'piece-glyph',
            color,
            `piece-${type}`,
            extraClass
        ].filter(Boolean).join(' ');
        glyph.dataset.pieceKey = key;
        glyph.dataset.pieceAsset = 'classic-2d-glyph';
        glyph.setAttribute('aria-label', `${color === 'white' ? 'White' : 'Black'} ${PIECE_NAMES[type]}`);
        return glyph;
    }

    function renderStartingBoard(board, options = {}) {
        if (!board) return 0;
        const files = ['a','b','c','d','e','f','g','h'];
        const startingRanks = ['rnbqkbnr','pppppppp','8','8','8','8','PPPPPPPP','RNBQKBNR'];
        const pieceClass = String(options.pieceClass || 'quick-play-piece');
        board.replaceChildren();

        startingRanks.forEach((rankText, rankIndex) => {
            const rank = 8 - rankIndex;
            const rankPieces = [];
            for (const token of rankText) {
                if (/\d/.test(token)) {
                    for (let count = 0; count < Number(token); count += 1) rankPieces.push('');
                } else {
                    rankPieces.push(token);
                }
            }
            rankPieces.forEach((token, fileIndex) => {
                const square = document.createElement('div');
                square.className = 'square ' + ((fileIndex + rank) % 2 === 0 ? 'dark' : 'light');
                square.dataset.square = files[fileIndex] + rank;
                square.setAttribute('role', 'gridcell');
                if (token) square.appendChild(create(token, {extraClass:pieceClass}));
                if (fileIndex === 0) {
                    const label = document.createElement('span');
                    label.className = 'coord rank';
                    label.textContent = String(rank);
                    square.appendChild(label);
                }
                if (rankIndex === 7) {
                    const label = document.createElement('span');
                    label.className = 'coord file';
                    label.textContent = files[fileIndex];
                    square.appendChild(label);
                }
                board.appendChild(square);
            });
        });
        return board.querySelectorAll('.piece-image,.piece-glyph').length;
    }

    const renderer = Object.freeze({
        version:'20260804-reference-sprite-1',
        sprite:SPRITE,
        positions:POSITIONS,
        pieceKey,
        currentTheme,
        isPremiumTheme,
        create,
        renderStartingBoard
    });

    window.NNChessPieces = renderer;
    document.dispatchEvent(new CustomEvent('nn:piece-renderer-ready', {detail:{renderer}}));
})();
