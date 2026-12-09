<template>
  <div
    class="ele-chat-wrapper"
    style="
      display: block;
      --ele-chat-file-item-padding: 10px 12px;
      --ele-chat-file-gap: 16px;
    "
  >
    <ele-card bordered header="附件卡片" style="--ele-chat-file-gap: 0">
      <div style="display: flex; flex-wrap: wrap">
        <FileCard
          :item="{
            name: '文件名称.png',
            description: 'png  123.45KB'
          }"
          style="margin: 0 16px 16px 0"
        />
        <FileCard
          :item="{
            name: '只读模式.zip',
            description: 'zip  678.9KB',
            readonly: true
          }"
          style="margin: 0 16px 16px 0"
        />
        <FileCard
          :item="{
            name: '失败状态.png',
            error: '上传失败',
            status: 'exception'
          }"
          style="margin: 0 16px 16px 0"
        />
        <FileCard
          :item="{
            name: '上传状态.png',
            description: '正在上传中...',
            status: 'uploading'
          }"
          style="margin: 0 16px 16px 0"
        />
      </div>
      <div style="margin: 8px 0 16px 0">文件后缀匹配内置图标</div>
      <div style="display: flex; flex-wrap: wrap">
        <FileCard
          v-for="item in fileItems"
          :key="item.name"
          :item="item"
          style="margin: 0 16px 16px 0"
        />
      </div>
    </ele-card>
    <ele-card bordered header="附件列表">
      <div style="max-width: 800px">
        <div style="margin: 0 0 18px 0">水平滚动</div>
        <ChatFiles :files="fileItems2" />
        <div style="margin: 28px 0 18px 0">垂直滚动</div>
        <ChatFiles
          :files="fileItems"
          overflow="scrollY"
          style="height: 260px"
        />
      </div>
    </ele-card>
  </div>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import {
    FileCard,
    ChatFiles
  } from 'ele-admin-plus/es/ele-chat/components/index';

  const fileItems = ref([
    { name: '图片文件.png', description: 'png  123.45KB' },
    { name: 'PDF文件.pdf', description: 'pdf  123.45KB' },
    { name: '文档文件.docx', description: 'docx  123.45KB' },
    { name: '表格文件.xlsx', description: 'xlsx  123.45KB' },
    { name: '演示文件.pptx', description: 'pptx  123.45KB' },
    { name: '音频文件.mp3', description: 'mp3  123.45KB' },
    { name: '视频文件.mp4', description: 'mp4  123.45KB' },
    { name: '文本文件.txt', description: 'txt  123.45KB' },
    { name: '代码文件.java', description: 'java  123.45KB' },
    { name: '网页文件.html', description: 'html  123.45KB' },
    { name: '压缩包文件.zip', description: 'zip  123.45KB' },
    { name: '安装包文件.apk', description: 'apk  123.45KB' },
    { name: '可执行程序.exe', description: 'exe  123.45KB' },
    { name: '安装包文件.ipa', description: 'ipa  123.45KB' },
    { name: 'Photoshop文件.psd', description: 'psd  123.45KB' },
    { name: '流程图文件.vsd', description: 'vsd  123.45KB' },
    { name: '工程图文件.dwg', description: 'dwg  123.45KB' },
    { name: 'Flash文件.swf', description: 'swf  123.45KB' },
    { name: '字体文件.ttf', description: 'ttf  123.45KB' },
    { name: '种子文件.torrent', description: 'torrent  123.45KB' },
    { name: '未知格式.vmdk', description: 'vmdk  123.45KB' },
    { name: '文件夹', description: '包含 12 个文件', isDirectory: true }
  ]);

  const fileItems2 = ref([
    { name: '图片文件.png', description: 'png  123.45KB' },
    { name: 'PDF文件.pdf', description: 'pdf  123.45KB' },
    { name: '文档文件.docx', description: 'docx  123.45KB' },
    { name: '表格文件.xlsx', description: 'xlsx  123.45KB' },
    { name: '演示文件.pptx', description: 'pptx  123.45KB' },
    { name: '音频文件.mp3', description: 'mp3  123.45KB' },
    { name: '视频文件.mp4', description: 'mp4  123.45KB' },
    { name: '文本文件.txt', description: 'txt  123.45KB' },
    { name: '代码文件.java', description: 'java  123.45KB' }
  ]);
</script>
